import { useCallback, useState } from 'react';
import DocumentPicker from 'react-native-document-picker';

export interface PickedImage {
  uri: string;
  name: string;
}

/** Image attachment picker. `error` is true when picking failed (a cancel is not an error). */
export function useTicketImage() {
  const [image, setImage] = useState<PickedImage | null>(null);
  const [error, setError] = useState(false);

  const pick = useCallback(async () => {
    setError(false);
    try {
      const [file] = await DocumentPicker.pick({
        type: [DocumentPicker.types.images],
      });
      if (file) {
        setImage({ uri: file.uri, name: file.name ?? 'ticket.jpg' });
      }
    } catch (e) {
      if (!DocumentPicker.isCancel(e)) {
        setError(true);
      }
    }
  }, []);

  const clear = useCallback(() => setImage(null), []);

  return { image, pickError: error, pick, clear };
}
