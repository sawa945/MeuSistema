import styled, { keyframes } from 'styled-components';

const spin = keyframes`
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
`;

export const FaceContainer = styled.div`
  position: relative;
  width: 640px;
  height: 480px;
  margin: 20px auto;
  border-radius: 8px;
  overflow: hidden;
  background: #000;
`;

export const Video = styled.video`
  width: 100%;
  height: 100%;
  object-fit: cover;
`;

export const Canvas = styled.canvas`
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
`;

export const StatusMessage = styled.div<{ error?: boolean }>`
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  background: ${props => props.error ? '#ff4444' : '#ffffff'};
  color: ${props => props.error ? '#ffffff' : '#000000'};
  padding: 15px 20px;
  border-radius: 4px;
  z-index: 10;
  text-align: center;
  box-shadow: 0 2px 4px rgba(0,0,0,0.2);
`;

export const LoadingSpinner = styled.div`
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  display: flex;
  flex-direction: column;
  align-items: center;
  color: #ffffff;
  z-index: 10;

  &::before {
    content: '';
    width: 40px;
    height: 40px;
    margin-bottom: 10px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #3498db;
    border-radius: 50%;
    animation: ${spin} 1s linear infinite;
  }
`; 