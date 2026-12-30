import type { Metadata } from "next";
import { RoadTrip } from "@/components/RoadTrip";

export const metadata: Metadata = { title: "USA Road Trip" };

export default function Page() {
  return <RoadTrip />;
}
