import React, { useEffect, useRef, useState } from 'react';
import { loadFaceApiModels, detectFace } from '../../services/faceApiService';
import { 
  FaceContainer, 
  Video, 
  Canvas, 
  StatusMessage,
  LoadingSpinner 
} from './styles';

interface FaceRecognitionProps {
  onValidFace: (isValid: boolean) => void;
}

const FaceRecognition: React.FC<FaceRecognitionProps> = ({ onValidFace }) => {
  const videoRef = useRef<HTMLVideoElement>(null);
  const canvasRef = useRef<HTMLCanvasElement>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string>('');

  useEffect(() => {
    const initializeFaceDetection = async () => {
      try {
        setIsLoading(true);
        const modelsLoaded = await loadFaceApiModels();
        
        if (!modelsLoaded) {
          throw new Error('Falha ao carregar modelos de reconhecimento facial');
        }

        await startVideo();
      } catch (err) {
        setError(err.message);
      } finally {
        setIsLoading(false);
      }
    };

    initializeFaceDetection();

    return () => {
      if (videoRef.current?.srcObject) {
        const tracks = (videoRef.current.srcObject as MediaStream).getTracks();
        tracks.forEach(track => track.stop());
      }
    };
  }, []);

  const startVideo = async () => {
    try {
      const stream = await navigator.mediaDevices.getUserMedia({
        video: {
          width: 640,
          height: 480,
          facingMode: 'user'
        }
      });

      if (videoRef.current) {
        videoRef.current.srcObject = stream;
      }
    } catch (err) {
      setError('Erro ao acessar a câmera. Verifique as permissões.');
    }
  };

  const handleVideoPlay = () => {
    const checkFace = setInterval(async () => {
      if (videoRef.current) {
        const isValidFace = await detectFace(videoRef.current);
        onValidFace(isValidFace);

        if (canvasRef.current && videoRef.current) {
          const displaySize = {
            width: videoRef.current.videoWidth,
            height: videoRef.current.videoHeight
          };
          
          if (isValidFace) {
            const detections = await faceapi
              .detectAllFaces(videoRef.current, new faceapi.TinyFaceDetectorOptions())
              .withFaceLandmarks();

            canvasRef.current.width = displaySize.width;
            canvasRef.current.height = displaySize.height;

            const context = canvasRef.current.getContext('2d');
            if (context) {
              context.clearRect(0, 0, displaySize.width, displaySize.height);
              faceapi.draw.drawDetections(canvasRef.current, detections);
              faceapi.draw.drawFaceLandmarks(canvasRef.current, detections);
            }
          }
        }
      }
    }, 100);

    return () => clearInterval(checkFace);
  };

  return (
    <FaceContainer>
      {isLoading && (
        <LoadingSpinner>
          Carregando modelos de reconhecimento facial...
        </LoadingSpinner>
      )}
      
      {error && (
        <StatusMessage error>{error}</StatusMessage>
      )}

      <Video
        ref={videoRef}
        autoPlay
        muted
        playsInline
        onPlay={handleVideoPlay}
      />
      <Canvas ref={canvasRef} />
    </FaceContainer>
  );
};

export default FaceRecognition; 