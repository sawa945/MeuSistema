import * as faceapi from 'face-api.js';

export const loadFaceApiModels = async () => {
  try {
    await Promise.all([
      faceapi.nets.tinyFaceDetector.loadFromUri('/models'),
      faceapi.nets.faceLandmark68Net.loadFromUri('/models'),
      faceapi.nets.faceRecognitionNet.loadFromUri('/models')
    ]);
    console.log('Modelos carregados com sucesso');
    return true;
  } catch (error) {
    console.error('Erro ao carregar modelos:', error);
    return false;
  }
};

export const detectFace = async (video: HTMLVideoElement) => {
  try {
    const detection = await faceapi
      .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions())
      .withFaceLandmarks();
    
    return detection !== undefined;
  } catch (error) {
    console.error('Erro na detecção facial:', error);
    return false;
  }
}; 