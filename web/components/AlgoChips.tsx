"use client";

import type { CSSProperties } from "react";
import { ALGOS } from "@/lib/algos";
import type { AlgoId } from "@/lib/types";

export function AlgoChips({ value, onChange }: { value: AlgoId; onChange: (id: AlgoId) => void }) {
  return (
    <div className="row wrap" role="radiogroup" aria-label="Algorithm">
      {ALGOS.map((a) => (
        <button
          key={a.id}
          type="button"
          role="radio"
          aria-checked={value === a.id}
          className={`chip${value === a.id ? " on" : ""}`}
          style={{ "--chip-color": a.color } as CSSProperties}
          onClick={() => onChange(a.id)}
          title={`${a.tag} · ${a.structure}`}
        >
          <span className="swatch" />
          {a.label}
        </button>
      ))}
    </div>
  );
}
