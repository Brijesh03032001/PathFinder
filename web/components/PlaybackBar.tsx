"use client";

import { Icon } from "./Icon";

interface Props {
  index: number;
  total: number;
  playing: boolean;
  speed: number;
  disabled?: boolean;
  onPlay: () => void;
  onPause: () => void;
  onRestart: () => void;
  onSeek: (i: number) => void;
  onSpeed: (v: number) => void;
  /** Extra live numbers, e.g. visited and frontier size. */
  children?: React.ReactNode;
}

const MIN_SPEED = 20;
const MAX_SPEED = 4000;

// The slider is logarithmic so slow speeds stay easy to pick.
const toSlider = (v: number) => (Math.log(v / MIN_SPEED) / Math.log(MAX_SPEED / MIN_SPEED)) * 100;
const fromSlider = (p: number) => Math.round(MIN_SPEED * Math.pow(MAX_SPEED / MIN_SPEED, p / 100));

export function PlaybackBar({ index, total, playing, speed, disabled, onPlay, onPause, onRestart, onSeek, onSpeed, children }: Props) {
  const fill = total > 0 ? (index / total) * 100 : 0;
  return (
    <div className="card toolbar">
      <button
        type="button"
        className="btn btn-icon"
        onClick={onRestart}
        disabled={disabled}
        aria-label="Restart"
        title="Restart"
      >
        <Icon name="restart" />
      </button>
      <button
        type="button"
        className="btn btn-icon"
        onClick={() => onSeek(Math.max(0, index - 1))}
        disabled={disabled}
        aria-label="Step back"
        title="Step back"
      >
        <Icon name="back" />
      </button>
      <button
        type="button"
        className="btn btn-primary btn-icon"
        onClick={playing ? onPause : onPlay}
        disabled={disabled}
        aria-label={playing ? "Pause" : "Play"}
        title={playing ? "Pause" : "Play"}
      >
        <Icon name={playing ? "pause" : "play"} />
      </button>
      <button
        type="button"
        className="btn btn-icon"
        onClick={() => onSeek(Math.min(total, index + 1))}
        disabled={disabled}
        aria-label="Step forward"
        title="Step forward"
      >
        <Icon name="forward" />
      </button>
      <input
        className="scrub"
        type="range"
        min={0}
        max={Math.max(1, total)}
        value={index}
        disabled={disabled}
        aria-label="Timeline"
        style={{ "--fill": `${fill}%` } as React.CSSProperties}
        onChange={(e) => onSeek(Number(e.target.value))}
      />
      <div className="counter">{children}</div>
      <label className="row hint" style={{ gap: 8 }}>
        Speed
        <input
          type="range"
          min={0}
          max={100}
          value={toSlider(speed)}
          style={{ width: 90, "--fill": `${toSlider(speed)}%` } as React.CSSProperties}
          aria-label="Playback speed"
          onChange={(e) => onSpeed(fromSlider(Number(e.target.value)))}
        />
      </label>
    </div>
  );
}
