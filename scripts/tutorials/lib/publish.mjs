import fs from 'node:fs';
import path from 'node:path';
import {spawnSync} from 'node:child_process';

import {run} from './common.mjs';
import {assembleNarrationTrack} from './narration.mjs';

function timestamp(seconds) {
  const milliseconds = Math.max(0, Math.round(seconds * 1000));
  const hours = Math.floor(milliseconds / 3_600_000);
  const minutes = Math.floor((milliseconds % 3_600_000) / 60_000);
  const secs = Math.floor((milliseconds % 60_000) / 1000);
  const remainder = milliseconds % 1000;

  return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')}.${String(remainder).padStart(3, '0')}`;
}

function verifyVideo(videoFile, maxBytes) {
  const metadata = JSON.parse(run('ffprobe', [
    '-v', 'error',
    '-show_entries', 'stream=codec_type,codec_name,width,height',
    '-show_entries', 'format=duration,size',
    '-of', 'json',
    videoFile,
  ]));
  const video = metadata.streams.find((stream) => stream.codec_type === 'video');
  const audio = metadata.streams.find((stream) => stream.codec_type === 'audio');
  const size = Number(metadata.format.size);
  const duration = Number(metadata.format.duration);

  if (!video || video.codec_name !== 'h264' || video.width !== 1280 || video.height !== 800) {
    throw new Error(`The rendered video is not 1280x800 H.264: ${videoFile}`);
  }
  if (!audio || audio.codec_name !== 'aac') {
    throw new Error(`The rendered video has no AAC narration track: ${videoFile}`);
  }
  if (!Number.isFinite(duration) || duration <= 0 || size <= 0 || size > maxBytes) {
    throw new Error(`The rendered video duration or size is invalid: ${videoFile} (${size} bytes, ${duration}s).`);
  }

  const volumeCheck = spawnSync('ffmpeg', [
    '-hide_banner',
    '-i', videoFile,
    '-af', 'volumedetect',
    '-f', 'null',
    '-',
  ], {encoding: 'utf8'});
  if (volumeCheck.error) {
    throw volumeCheck.error;
  }
  if (volumeCheck.status !== 0) {
    throw new Error(`Could not measure narration volume for ${videoFile}: ${volumeCheck.stderr}`);
  }
  const meanVolume = volumeCheck.stderr.match(/mean_volume:\s*(-?[\d.]+)\s*dB/);

  if (!meanVolume || !Number.isFinite(Number(meanVolume[1]))) {
    throw new Error(`The rendered video narration is silent or could not be measured: ${videoFile}`);
  }
}

export function publishTutorial({slug, title, chapters, duration, workDir, outputDir}) {
  fs.mkdirSync(outputDir, {recursive: true});
  const audioFile = path.join(workDir, 'narration.wav');
  const sourceFile = path.join(workDir, 'take.webm');
  const videoFile = path.join(outputDir, `${slug}.mp4`);
  const posterFile = path.join(outputDir, `${slug}.jpg`);
  const captionsFile = path.join(outputDir, `${slug}.vtt`);
  const chaptersFile = path.join(outputDir, `${slug}.chapters.vtt`);

  assembleNarrationTrack(chapters, audioFile, duration);

  run('ffmpeg', [
    '-hide_banner',
    '-loglevel', 'error',
    '-y',
    '-i', sourceFile,
    '-i', audioFile,
    '-map', '0:v:0',
    '-map', '1:a:0',
    '-vf', 'scale=1280:800:flags=lanczos',
    '-c:v', 'libx264',
    '-preset', 'slow',
    '-crf', '24',
    '-pix_fmt', 'yuv420p',
    '-movflags', '+faststart',
    '-c:a', 'aac',
    '-b:a', '128k',
    '-ar', '48000',
    '-shortest',
    videoFile,
  ]);

  run('ffmpeg', [
    '-hide_banner',
    '-loglevel', 'error',
    '-y',
    '-ss', '2',
    '-i', videoFile,
    '-frames:v', '1',
    '-q:v', '2',
    posterFile,
  ]);

  const cues = chapters.map((chapter) => [
    `${timestamp(chapter.offset)} --> ${timestamp(Math.min(duration, chapter.offset + chapter.audioDuration))}`,
    chapter.narration.replace(/[<>&]/g, (character) => ({
      '<': '&lt;',
      '>': '&gt;',
      '&': '&amp;',
    })[character]),
  ].join('\n'));
  const chapterCues = chapters.map((chapter, index) => [
    String(index + 1),
    `${timestamp(chapter.offset)} --> ${timestamp(chapter.offset + chapter.duration)}`,
    chapter.title,
  ].join('\n'));

  fs.writeFileSync(captionsFile, `WEBVTT\n\n${cues.join('\n\n')}\n`, 'utf8');
  fs.writeFileSync(chaptersFile, `WEBVTT\n\n${chapterCues.join('\n\n')}\n`, 'utf8');
  verifyVideo(videoFile, 10 * 1024 * 1024);

  return {videoFile, posterFile, captionsFile, chaptersFile, title};
}
