export const aiRiskData = {
    location: 'Padang, Sumatera Barat',
    risk: {
        score: 65,
        level: 'Sedang',
        description: 'Terdapat potensi risiko yang perlu mendapatkan perhatian dan pemantauan lebih lanjut.',
        lastUpdated: 'Baru saja',
    },
    weather: {
        temperature: 28,
        humidity: 80,
        condition: 'Berawan',
        icon: '⛅',
        windSpeed: '12 km/jam',
    },
    warning: {
        title: 'Peringatan Kondisi Lingkungan',
        message: 'Tetap waspada terhadap perubahan cuaca dan kondisi lingkungan di sekitar lokasi pemantauan.',
        level: 'warning',
    },
    recommendations: [
        {
            id: 1,
            title: 'Pantau Perubahan Cuaca',
            description: 'Perhatikan perubahan cuaca sebelum melakukan perjalanan.',
            category: 'Cuaca',
            priority: 'Tinggi',
        },
        {
            id: 2,
            title: 'Periksa Kondisi Lokasi',
            description: 'Pastikan lokasi tujuan berada dalam kondisi aman.',
            category: 'Keselamatan',
            priority: 'Sedang',
        },
        {
            id: 3,
            title: 'Perhatikan Informasi Risiko',
            description: 'Gunakan peta risiko untuk membantu menentukan perjalanan.',
            category: 'Perjalanan',
            priority: 'Sedang',
        },
    ],
};
