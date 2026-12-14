import { useCallback, useEffect, useRef, useState } from 'react';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { toApiError, type ApiErrorKind } from '../../api';
import type { SharedContentParamList } from '../../navigation/types';

export type DetailStatus = 'loading' | 'ready' | 'error';

/**
 * Loads a survey's detail (questions). If the user already answered it, replaces the current
 * screen with the "already submitted" route so Back does not return to the questions.
 */
export function useSurveyDetail<T extends { answered: boolean }>(
  load: () => Promise<T>,
  alreadyAnsweredRoute: 'submitedSurvey' | 'submitedSurveyHappy',
): {
  status: DetailStatus;
  detail: T | null;
  errorKind: ApiErrorKind | null;
  retry: () => void;
} {
  const navigation =
    useNavigation<NativeStackNavigationProp<SharedContentParamList>>();
  const [status, setStatus] = useState<DetailStatus>('loading');
  const [detail, setDetail] = useState<T | null>(null);
  const [errorKind, setErrorKind] = useState<ApiErrorKind | null>(null);
  const [attempt, setAttempt] = useState(0);
  const loadRef = useRef(load);
  loadRef.current = load;

  useEffect(() => {
    let active = true;
    setStatus('loading');
    loadRef
      .current()
      .then(result => {
        if (!active) {
          return;
        }
        if (result.answered) {
          navigation.replace(alreadyAnsweredRoute);
          return;
        }
        setDetail(result);
        setStatus('ready');
      })
      .catch(error => {
        if (active) {
          setErrorKind(toApiError(error).kind);
          setStatus('error');
        }
      });
    return () => {
      active = false;
    };
  }, [attempt, alreadyAnsweredRoute, navigation]);

  const retry = useCallback(() => setAttempt(n => n + 1), []);
  return { status, detail, errorKind, retry };
}
