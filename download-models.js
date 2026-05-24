const fs = require('fs');
const https = require('https');
const path = require('path');
const faceapi = require('face-api.js');

const modelsDir = './public/models';

// Criar pasta models se não existir
if (!fs.existsSync(modelsDir)){
    fs.mkdirSync(modelsDir, { recursive: true });
}

const modelFiles = [
    'tiny_face_detector_model-weights_manifest.json',
    'tiny_face_detector_model-shard1',
    'face_landmark_68_model-weights_manifest.json',
    'face_landmark_68_model-shard1',
    'face_recognition_model-weights_manifest.json',
    'face_recognition_model-shard1',
];

const baseUrl = 'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights/';

modelFiles.forEach(file => {
    const url = baseUrl + file;
    const filePath = path.join(modelsDir, file);
    
    https.get(url, (response) => {
        const fileStream = fs.createWriteStream(filePath);
        response.pipe(fileStream);
        
        fileStream.on('finish', () => {
            console.log(`Downloaded: ${file}`);
            fileStream.close();
        });
    }).on('error', (err) => {
        console.error(`Error downloading ${file}:`, err);
    });
}); 

async function loadModels() {
    try {
        await faceapi.nets.tinyFaceDetector.loadFromUri('/models');
        await faceapi.nets.faceLandmark68Net.loadFromUri('/models');
        await faceapi.nets.faceRecognitionNet.loadFromUri('/models');
        console.log('Modelos carregados com sucesso');
        initFaceRecognition();
    } catch (error) {
        console.error('Erro ao carregar modelos:', error);
    }
}

document.addEventListener('DOMContentLoaded', loadModels); 