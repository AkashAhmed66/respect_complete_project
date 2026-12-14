const YOUTUBE_ID =
  /(?:youtu\.be\/|v\/|\/u\/\w\/|embed\/|watch\?v=|&v=|\?v=|\/shorts\/)([^#&?]{11})/;

/** Extract the 11 character video id from any common YouTube URL, or null. */
export function getYouTubeVideoId(
  url: string | null | undefined,
): string | null {
  if (!url) {
    return null;
  }
  const match = url.match(YOUTUBE_ID);
  return match ? match[1] : null;
}
