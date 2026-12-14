import {useRef} from 'react';
import useBaseUrl from '@docusaurus/useBaseUrl';

type TutorialVideoProps = {
  slug: string;
  title: string;
  chapters: string[];
};

export default function TutorialVideo({slug, title, chapters}: TutorialVideoProps) {
  const video = useRef<HTMLVideoElement>(null);
  const source = useBaseUrl(`/videos/${slug}.mp4`);
  const poster = useBaseUrl(`/videos/${slug}.jpg`);
  const captions = useBaseUrl(`/videos/${slug}.vtt`);
  const chapterTrack = useBaseUrl(`/videos/${slug}.chapters.vtt`);

  return (
    <figure className="margin-bottom--lg">
      <video
        ref={video}
        controls
        preload="metadata"
        poster={poster}
        aria-label={title}
        style={{width: '100%', borderRadius: 'var(--ifm-global-radius)'}}>
        <source src={source} type="video/mp4" />
        <track kind="captions" src={captions} srcLang="en" label="English" default />
        <track kind="chapters" src={chapterTrack} srcLang="en" label="Chapters" />
        Your browser does not support embedded video.
      </video>
      <figcaption className="margin-top--sm">
        <strong>{title}</strong>
        <ol className="margin-top--sm">
          {chapters.map((chapter) => (
            <li key={chapter}>
              {chapter}
            </li>
          ))}
        </ol>
      </figcaption>
    </figure>
  );
}
