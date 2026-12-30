import type { Metadata } from "next";
import { TutorHub } from "@/components/TutorHub";

export const metadata: Metadata = { title: "AI Tutor" };

export default function Page() {
  return <TutorHub />;
}
