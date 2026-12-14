import react, {useState} from 'react';
import ChangeProfileContext from './ChangeProfileContext';
import AsyncStorage from '@react-native-async-storage/async-storage';
import axios from 'axios';

const ChangeProfileState = props => {
  const [user, setUser] = useState(null);
  const [noticeCount, setNoticeCount] = useState(0);
  const [tipsCount, setTipsCount] = useState(0);
  const [ticketCount, setTicketCount] = useState(0);
  const [quizCount, setQuizCount] = useState(0);
  const [trainingCount, setTrainingCount] = useState(0);
  const [surveyCount, setSurveyCount] = useState(0);
  const [moreCount, setMoreCount] = useState(0);
  const [reRender, setReRender] = useState(true);

  const URL =
    'https://infinitycsr.nbm-intl.com/public/api/get-notification-count/userId/';
  const POST_URL =
    'https://infinitycsr.nbm-intl.com/public/api/flush-notification-count';

  const update = value => {
    setUser(value);
  };
  const updateCounter = async () => {
    try {
      setTimeout(async () => {
        const value = await AsyncStorage.getItem('user');
        const userr = JSON.parse(value);

        const response = await axios.get(URL + userr.id);
        // console.log('Data received:', response.data);
        const data = response.data;

        setNoticeCount(data.notice_count);
        setTipsCount(data.tips_count);
        setTicketCount(data.ticket_count);
        setQuizCount(data.quiz_count);
        setTrainingCount(data.training_count);
        setSurveyCount(data.survey_count);
        setMoreCount(data.more_count);
      }, 2000);
    } catch (error) {
      console.error('Error fetching counter data:', error);
    }
  };
  const flushCounter = async counter => {
    try {
      const value = await AsyncStorage.getItem('user');
      const userr = JSON.parse(value);

      const payload = {
        user_id: userr.id,
        factory_id: userr.factory_id,
        counter,
      };
      const response = await axios.post(POST_URL, payload);
      // console.log('Data posted successfully:', response.data);
      updateCounter();
    } catch (error) {
      console.error('Error posting counter data:', error);
    }
  };
  return (
    <ChangeProfileContext.Provider
      value={{
        user,
        update,
        noticeCount,
        setNoticeCount,
        tipsCount,
        setTipsCount,
        ticketCount,
        setTicketCount,
        quizCount,
        setQuizCount,
        trainingCount,
        setTrainingCount,
        surveyCount,
        setSurveyCount,
        moreCount,
        setMoreCount,
        updateCounter,
        flushCounter,
        reRender,
        setReRender
      }}>
      {props.children}
    </ChangeProfileContext.Provider>
  );
};
export default ChangeProfileState;
