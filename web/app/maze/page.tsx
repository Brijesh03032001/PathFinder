import type { Metadata } from "next";
import { MazeLab } from "@/components/MazeLab";

export const metadata: Metadata = { title: "Maze Lab" };

export default function Page() {
  return <MazeLab />;
}
