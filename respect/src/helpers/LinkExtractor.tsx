class LinkExtractor {
    static getYouTubeVideoID(url : string): any {
        const regExp = /^.*(youtu\.be\/|v\/|\/u\/\w\/|embed\/|watch\?v=|\&v=|\?v=|\&v=|\/shorts\/)([^#\&\?]*).*/;
        const match = url.match(regExp);
        
        if (match && match[2].length === 11) {
          return match[2];
        } else {
          return null;
        }
      }
  }
  
  export default LinkExtractor;