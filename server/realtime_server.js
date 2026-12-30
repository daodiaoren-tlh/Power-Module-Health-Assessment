const io = require('socket.io')(3000, {
    cors: {
        origin: "*",
        methods: ["GET", "POST"]
    }
});

// 模拟实时数据生成
function generateRealtimeData() {
    const now = new Date();
    const timeLabels = [];
    const voltageData = [];
    const currentData = [];
    
    // 生成过去30分钟的数据
    for (let i = 29; i >= 0; i--) {
        const time = new Date(now.getTime() - i * 60000);
        timeLabels.push(time.toLocaleTimeString());
        
        // 模拟电压波动 (380V ± 5%)
        voltageData.push(380 + (Math.random() * 38 - 19));
        
        // 模拟电流波动 (100A ± 20%)
        currentData.push(100 + (Math.random() * 40 - 20));
    }
    
    return {
        timeLabels,
        voltage: voltageData,
        current: currentData,
        temperature: Math.round(60 + Math.random() * 30), // 60-90°C
        predictedLife: Math.round(800 + Math.random() * 400), // 800-1200小时
        efficiency: Math.round(85 + Math.random() * 15) // 85-100%
    };
}

// 定时发送数据
setInterval(() => {
    const data = generateRealtimeData();
    io.emit('realtime_data', data);
}, 1000);

console.log('WebSocket server running on port 3000');