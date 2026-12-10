<?php

namespace App\Services\FaceRecognition;

use App\Services\FaceRecognition\Contracts\FaceRecognitionDriver;
use App\Services\FaceRecognition\Data\FaceEnrollment;
use App\Services\FaceRecognition\Data\FaceMatch;
use App\Services\FaceRecognition\Data\LivenessResult;
use App\Services\FaceRecognition\Exceptions\FaceRecognitionException;
use App\Services\FaceRecognition\Exceptions\LivenessFailedException;
use App\Services\FaceRecognition\Exceptions\MultipleFacesException;
use App\Services\FaceRecognition\Exceptions\NoFaceDetectedException;
use App\Services\FaceRecognition\Exceptions\ProviderException;
use Aws\Exception\AwsException;
use Aws\Rekognition\RekognitionClient;
use Illuminate\Support\Facades\Cache;

/**
 * AWS Rekognition face collections.
 *
 * Collections hold face vectors, not images. The client is built lazily with
 * the company's own credentials (or the SDK default provider chain when the
 * company uses an IAM role), and credentials are never logged.
 */
final class RekognitionDriver implements FaceRecognitionDriver
{
    private ?RekognitionClient $client = null;

    /** @var array<string, bool> */
    private array $collections = [];

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(private readonly array $config) {}

    public function ensureCollection(string $collectionId): void
    {
        $cacheKey = $this->collectionCacheKey($collectionId);

        if (isset($this->collections[$collectionId]) || Cache::has($cacheKey)) {
            $this->collections[$collectionId] = true;

            return;
        }

        try {
            $this->client()->createCollection(['CollectionId' => $collectionId]);
        } catch (AwsException $exception) {
            if ($exception->getAwsErrorCode() !== 'ResourceAlreadyExistsException') {
                throw $this->mapException($exception);
            }
        }

        Cache::put($cacheKey, true, now()->addDay());

        $this->collections[$collectionId] = true;
    }

    public function enroll(string $collectionId, string $externalId, string $imageBytes): FaceEnrollment
    {
        $this->ensureCollection($collectionId);

        try {
            $result = $this->client()->indexFaces([
                'CollectionId' => $collectionId,
                'ExternalImageId' => $externalId,
                'Image' => ['Bytes' => $imageBytes],
                'MaxFaces' => 1,
                'QualityFilter' => $this->option('quality_filter', 'MEDIUM'),
            ]);
        } catch (AwsException $exception) {
            if ($exception->getAwsErrorCode() === 'ResourceNotFoundException') {
                $this->forgetCollection($collectionId);
                $this->ensureCollection($collectionId);
                try {
                    $result = $this->client()->indexFaces([
                        'CollectionId' => $collectionId,
                        'ExternalImageId' => $externalId,
                        'Image' => ['Bytes' => $imageBytes],
                        'MaxFaces' => 1,
                        'QualityFilter' => $this->option('quality_filter', 'MEDIUM'),
                    ]);
                } catch (AwsException $retryException) {
                    throw $this->mapException($retryException);
                }
            } else {
                throw $this->mapException($exception);
            }
        }

        $record = $result['FaceRecords'][0] ?? null;

        if (! is_array($record) || ! isset($record['Face']['FaceId'])) {
            throw new NoFaceDetectedException;
        }

        $detail = (array) ($record['FaceDetail'] ?? []);

        return new FaceEnrollment(
            (string) $record['Face']['FaceId'],
            (float) ($detail['Confidence'] ?? 0),
            $this->qualityScore($detail),
        );
    }

    public function search(string $collectionId, string $imageBytes, float $threshold): ?FaceMatch
    {
        $this->ensureCollection($collectionId);

        return $this->searchOnce($collectionId, $imageBytes, $threshold, true);
    }

    public function delete(string $collectionId, array $faceIds): void
    {
        $faceIds = array_values(array_filter($faceIds, fn (mixed $id): bool => is_string($id) && $id !== ''));

        if ($faceIds === []) {
            return;
        }

        try {
            $this->client()->deleteFaces([
                'CollectionId' => $collectionId,
                'FaceIds' => $faceIds,
            ]);
        } catch (AwsException $exception) {
            if ($exception->getAwsErrorCode() === 'ResourceNotFoundException') {
                return;
            }

            throw $this->mapException($exception);
        }
    }

    public function verifyLiveness(array $frames, array $actions, string $canonicalImage): LivenessResult
    {
        $canonical = $this->detectFaces($canonicalImage);

        if (count($canonical) === 0) {
            throw new NoFaceDetectedException;
        }

        if (count($canonical) > 1) {
            throw new MultipleFacesException;
        }

        if ($actions === []) {
            return LivenessResult::pass();
        }

        $detections = [];

        foreach ($actions as $action) {
            $detections[$action] = [];

            foreach ($frames[$action] ?? [] as $bytes) {
                if (is_string($bytes) && $bytes !== '') {
                    $detections[$action][] = $this->detectFaces($bytes);
                }
            }
        }

        $result = (new LivenessEvaluator)->evaluate(
            $detections,
            $actions,
            $canonical,
            $this->livenessConfig(),
        );

        if (! $result->passed) {
            throw new LivenessFailedException($result);
        }

        return $result;
    }

    private function searchOnce(string $collectionId, string $imageBytes, float $threshold, bool $retry): ?FaceMatch
    {
        try {
            $result = $this->client()->searchFacesByImage([
                'CollectionId' => $collectionId,
                'FaceMatchThreshold' => $threshold,
                'Image' => ['Bytes' => $imageBytes],
                'MaxFaces' => max(1, (int) $this->option('max_faces', 1)),
                'QualityFilter' => $this->option('quality_filter', 'AUTO'),
            ]);
        } catch (AwsException $exception) {
            $code = $exception->getAwsErrorCode();

            if ($code === 'InvalidParameterException') {
                return null;
            }

            if ($code === 'ResourceNotFoundException' && $retry) {
                $this->forgetCollection($collectionId);
                $this->ensureCollection($collectionId);

                return $this->searchOnce($collectionId, $imageBytes, $threshold, false);
            }

            throw $this->mapException($exception);
        }

        $match = $result['FaceMatches'][0] ?? null;

        if (! is_array($match) || ! isset($match['Face']['FaceId'])) {
            return null;
        }

        $externalId = (string) ($match['Face']['ExternalImageId'] ?? '');

        if ($externalId === '') {
            return null;
        }

        return new FaceMatch(
            (string) $match['Face']['FaceId'],
            $externalId,
            (float) ($match['Similarity'] ?? 0),
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function detectFaces(string $imageBytes): array
    {
        try {
            $result = $this->client()->detectFaces([
                'Image' => ['Bytes' => $imageBytes],
                'Attributes' => ['ALL'],
            ]);
        } catch (AwsException $exception) {
            if ($exception->getAwsErrorCode() === 'InvalidParameterException') {
                return [];
            }

            throw $this->mapException($exception);
        }

        return array_values(array_filter(
            (array) ($result['FaceDetails'] ?? []),
            fn (mixed $face): bool => is_array($face),
        ));
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    private function qualityScore(array $detail): float
    {
        $quality = (array) ($detail['Quality'] ?? []);

        if ($quality === []) {
            return 0.0;
        }

        $brightness = (float) ($quality['Brightness'] ?? 0);
        $sharpness = (float) ($quality['Sharpness'] ?? 0);

        return round(($brightness + $sharpness) / 2, 2);
    }

    private function client(): RekognitionClient
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $region = (string) ($this->config['region'] ?? '');

        if ($region === '') {
            throw ProviderException::unavailable('The face recognition region is not configured.');
        }

        $args = array_replace((array) ($this->config['options'] ?? []), [
            'version' => 'latest',
            'region' => $region,
        ]);

        $credentials = $this->config['credentials'] ?? null;

        if (is_array($credentials) && $credentials !== []) {
            $args['credentials'] = $credentials;
        } else {
            unset($args['credentials']);
        }

        return $this->client = new RekognitionClient($args);
    }

    /**
     * @return array<string, mixed>
     */
    private function livenessConfig(): array
    {
        return (array) ($this->config['liveness'] ?? []);
    }

    private function option(string $key, mixed $default): mixed
    {
        return $this->config['options'][$key] ?? $default;
    }

    private function collectionCacheKey(string $collectionId): string
    {
        return 'face-recognition:collection:' . $collectionId;
    }

    private function forgetCollection(string $collectionId): void
    {
        unset($this->collections[$collectionId]);
        Cache::forget($this->collectionCacheKey($collectionId));
    }

    private function mapException(AwsException $exception): FaceRecognitionException
    {
        report($exception);

        return match ($exception->getAwsErrorCode()) {
            'AccessDeniedException',
            'UnrecognizedClientException',
            'InvalidSignatureException',
            'ExpiredTokenException',
            'IncompleteSignatureException' => new ProviderException(
                'The face recognition credentials were rejected. Ask HR to check the provider settings.'
            ),
            'ThrottlingException',
            'ProvisionedThroughputExceededException' => ProviderException::unavailable(
                'The face recognition provider is busy. Please try again in a moment.'
            ),
            default => ProviderException::unavailable(),
        };
    }
}
