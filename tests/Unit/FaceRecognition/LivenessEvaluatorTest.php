<?php

use App\Services\FaceRecognition\LivenessEvaluator;

function face(array $overrides = []): array
{
    return array_replace_recursive([
        'Confidence' => 99.0,
        'EyesOpen' => ['Value' => true, 'Confidence' => 99.0],
        'Pose' => ['Yaw' => 0.0],
    ], $overrides);
}

function closedEyes(): array
{
    return face(['EyesOpen' => ['Value' => false, 'Confidence' => 99.0]]);
}

function turnedLeft(): array
{
    return face(['Pose' => ['Yaw' => -30.0]]);
}

function turnedRight(): array
{
    return face(['Pose' => ['Yaw' => 30.0]]);
}

beforeEach(function () {
    $this->evaluator = new LivenessEvaluator;
    $this->config = [
        'min_passing_frames' => 2,
        'eyes_open_confidence' => 80,
        'turn_threshold_degrees' => 18,
        'min_face_confidence' => 90,
        'min_frame_face_confidence' => 80,
    ];
});

it('passes a blink challenge when eyes are closed in enough frames', function () {
    $result = $this->evaluator->evaluate(
        ['blink' => [[closedEyes()], [closedEyes()], [face()]]],
        ['blink'],
        [face()],
        $this->config,
    );

    expect($result->passed)->toBeTrue()
        ->and($result->checks['blink'])->toBeTrue();
});

it('fails a blink challenge when only one frame shows closed eyes', function () {
    $result = $this->evaluator->evaluate(
        ['blink' => [[closedEyes()], [face()], [face()]]],
        ['blink'],
        [face()],
        $this->config,
    );

    expect($result->passed)->toBeFalse()
        ->and($result->checks['blink'])->toBeFalse()
        ->and($result->reason)->toBe('liveness_failed');
});

it('passes a directional head turn and rejects the opposite direction', function () {
    $pass = $this->evaluator->evaluate(
        ['turn_left' => [[turnedLeft()], [turnedLeft()], [face()]]],
        ['turn_left'],
        [face()],
        $this->config,
    );

    $fail = $this->evaluator->evaluate(
        ['turn_left' => [[turnedRight()], [turnedRight()], [face()]]],
        ['turn_left'],
        [face()],
        $this->config,
    );

    expect($pass->passed)->toBeTrue()
        ->and($fail->passed)->toBeFalse();
});

it('fails when the canonical frame has more than one face', function () {
    $result = $this->evaluator->evaluate(
        ['blink' => [[closedEyes()], [closedEyes()]]],
        ['blink'],
        [face(), face()],
        $this->config,
    );

    expect($result->passed)->toBeFalse()
        ->and($result->reason)->toBe('multiple_faces');
});

it('fails when no face is detected in the canonical frame', function () {
    $result = $this->evaluator->evaluate(
        ['blink' => [[closedEyes()], [closedEyes()]]],
        ['blink'],
        [],
        $this->config,
    );

    expect($result->passed)->toBeFalse()
        ->and($result->reason)->toBe('no_face');
});

it('requires a face in each liveness frame', function () {
    $result = $this->evaluator->evaluate(
        ['blink' => [[closedEyes(), face()], [closedEyes()]]],
        ['blink'],
        [face()],
        $this->config,
    );

    expect($result->passed)->toBeFalse();
});
