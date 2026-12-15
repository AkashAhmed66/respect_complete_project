<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tutorial Gallery | RESPECT</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon3.jpg') }}" />
    <style>
        /* Reset basic elements */
        body, h1, h2, ul {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 25%, #dee2e6 50%, #f1f3f4 75%, #ffffff 100%);
            background-attachment: fixed;
            min-height: 100vh;
        }

        /* Header styling */
        .header {
            background: linear-gradient(135deg, #666cff 0%, #5a67d8 25%, #4c63d2 50%, #3f56cc 75%, #324cc5 100%);
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(102, 108, 255, 0.3);
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 255, 255, 0.12) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.10) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(255, 255, 255, 0.08) 0%, transparent 50%);
            z-index: 1;
        }
        
        .header::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                url("data:image/svg+xml,%3Csvg width='150' height='150' viewBox='0 0 150 150' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23ffffff' stroke-width='1.5' opacity='0.06'%3E%3C!-- Document/Report --%3E%3Crect x='40' y='30' width='35' height='50' rx='3'/%3E%3Cline x1='48' y1='42' x2='67' y2='42'/%3E%3Cline x1='48' y1='50' x2='67' y2='50'/%3E%3Cline x1='48' y1='58' x2='60' y2='58'/%3E%3C!-- Communication Bubble --%3E%3Ccircle cx='100' cy='50' r='18'/%3E%3Cpath d='M87,65 L100,75 L113,65'/%3E%3C!-- Balance/Justice Scale --%3E%3Cpath d='M60,100 L90,100 M75,85 L75,115 M65,85 L65,95 M85,85 L85,95'/%3E%3Ccircle cx='65' cy='102' r='6'/%3E%3Ccircle cx='85' cy='102' r='6'/%3E%3C/g%3E%3C/svg%3E"),
                url("data:image/svg+xml,%3Csvg width='200' height='200' viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23ffffff' stroke-width='1' opacity='0.04'%3E%3C!-- Network/Communication --%3E%3Ccircle cx='100' cy='60' r='8'/%3E%3Ccircle cx='130' cy='90' r='8'/%3E%3Ccircle cx='70' cy='90' r='8'/%3E%3Ccircle cx='100' cy='120' r='8'/%3E%3Cline x1='100' y1='60' x2='130' y2='90'/%3E%3Cline x1='100' y1='60' x2='70' y2='90'/%3E%3Cline x1='70' y1='90' x2='100' y2='120'/%3E%3Cline x1='130' y1='90' x2='100' y2='120'/%3E%3C/g%3E%3C/svg%3E");
            background-size: 300px 300px, 400px 400px;
            background-position: 0 0, 150px 50px;
            z-index: 1;
            animation: headerFloat 30s infinite linear;
        }

        @keyframes headerFloat {
            0% { transform: translateX(0px) translateY(0px); }
            25% { transform: translateX(-15px) translateY(-8px); }
            50% { transform: translateX(-20px) translateY(-10px); }
            75% { transform: translateX(-10px) translateY(-5px); }
            100% { transform: translateX(0px) translateY(0px); }
        }

        .header-content {
            position: relative;
            z-index: 2;
            text-align: center;
            max-width: 800px;
            padding: 20px;
        }

        .header h1 {
            font-size: 2.5em;
            font-weight: 600;
            margin-bottom: 10px;
            line-height: 1.2;
            letter-spacing: -0.02em;
        }

        .header .subtitle {
            font-size: 1.1em;
            font-weight: 300;
            opacity: 0.9;
            margin-top: 10px;
        }

        /* Main content styling */
        .container {
            max-width: 900px;
            margin: 30px auto;
            padding: 30px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 
                0 10px 40px rgba(102, 108, 255, 0.1),
                0 2px 8px rgba(0, 0, 0, 0.05);
            border-radius: 16px;
            border: 1px solid rgba(102, 108, 255, 0.1);
            position: relative;
            overflow: hidden;
        }
        
        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #666cff, #5a67d8, #4c63d2);
            z-index: 1;
        }

        .container h2 {
            margin-bottom: 30px;
            font-size: 2.2em;
            text-align: center;
            color: #2c3e50;
            font-weight: 600;
            position: relative;
            padding-bottom: 15px;
        }
        
        .container h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: linear-gradient(90deg, #666cff, #5a67d8);
            border-radius: 2px;
        }

        .video-list {
            list-style: none;
            padding: 0;
        }

        .video-list li {
            padding: 20px;
            border: 1px solid rgba(102, 108, 255, 0.1);
            border-radius: 12px;
            margin-bottom: 16px;
            cursor: pointer;
            position: relative;
            background: rgba(255, 255, 255, 0.8);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .video-list li::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(to bottom, #666cff, #5a67d8);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .video-list li:hover {
            background: rgba(102, 108, 255, 0.04);
            border-color: rgba(102, 108, 255, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 108, 255, 0.15);
        }
        
        .video-list li:hover::before {
            opacity: 1;
        }

        .video-list li:last-child {
            margin-bottom: 0;
        }

        .video-list li strong {
            display: block;
            font-size: 1.3em;
            font-weight: 600;
            color: #2c3e50;
            margin-left: 10px;
        }
        
        .video-list li .video-header {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .video-list li .video-icon {
            font-size: 1.5em;
            color: #666cff;
            opacity: 0.8;
        }

        .video-list video {
            display: none; /* Videos are hidden initially */
            width: 100%;
            border-radius: 12px;
            margin-top: 20px;
            opacity: 0;
            transform: scale(0.95);
            transition: all 0.4s ease;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            border: 2px solid rgba(102, 108, 255, 0.1);
        }

        .video-list video.show {
            display: block;
            opacity: 1;
            transform: scale(1);
        }

        /* Responsive design */
        @media (max-width: 600px) {
            .header {
                height: 160px;
            }
            
            .header h1 {
                font-size: 1.8em;
                line-height: 1.3;
            }
            
            .header .subtitle {
                font-size: 1em;
            }

            .header-content {
                padding: 15px;
            }

            .container {
                margin: 20px 15px;
                padding: 20px;
                border-radius: 12px;
            }

            .container h2 {
                font-size: 1.6em;
                margin-bottom: 25px;
            }
            
            .video-list li {
                padding: 16px;
                margin-bottom: 12px;
                border-radius: 10px;
            }
            
            .video-list li strong {
                font-size: 1.1em;
            }
            
            .video-list li .video-header {
                gap: 12px;
            }
        }

        @media (max-width: 480px) {
            .header h1 {
                font-size: 1.5em;
            }
            
            .header .subtitle {
                font-size: 0.9em;
            }
            
            .container {
                margin: 15px 10px;
                padding: 15px;
            }
            
            .container h2 {
                font-size: 1.4em;
            }
            
            .video-list li {
                padding: 12px;
            }
        }
    </style>
</head>
<body>

    <!-- Header Section -->
    <div class="header">
        <div class="header-content">
            <h1>Grievance Mechanism & Learning App</h1>
            <div class="subtitle">Professional Tutorial Portal</div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <h2>Tutorial Videos</h2>
        <ul class="video-list">
            @php
                use Illuminate\Support\Facades\File;

                $videoFiles = File::files(public_path('videos'));

                usort($videoFiles, function ($a, $b) {
                    return substr($a->getFilename(), 0, 3) <=> substr($b->getFilename(), 0, 3);
                });
            @endphp
            @foreach ($videoFiles as $video)
                <li>
                    <div class="video-header">
                        <span class="video-icon">🎞️</span>
                        <strong>{{ $video->getFilenameWithoutExtension() }}</strong>
                    </div>
                    <video controls>
                        <source src="{{ asset('videos/' . $video->getFilename()) }}" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                </li>
            @endforeach
        </ul>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const listItems = document.querySelectorAll('.video-list li');
            let currentlyVisibleVideo = null;

            listItems.forEach(item => {
                item.addEventListener('click', () => {
                    const video = item.querySelector('video');

                    // Hide the currently visible video
                    if (currentlyVisibleVideo && currentlyVisibleVideo !== video) {
                        currentlyVisibleVideo.classList.remove('show');
                        currentlyVisibleVideo.style.display = 'none';
                    }

                    // Toggle the current video's visibility
                    if (video.classList.contains('show')) {
                        video.classList.remove('show');
                        video.style.display = 'none';
                        currentlyVisibleVideo = null;
                    } else {
                        video.style.display = 'block';
                        setTimeout(() => video.classList.add('show'), 10); // Add transition effect
                        currentlyVisibleVideo = video;
                    }
                });
            });
        });

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                document.querySelectorAll('video').forEach(video => video.pause());
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            const videos = document.querySelectorAll('video');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) {
                        entry.target.pause();
                    }
                });
            }, { threshold: 0.1 });

            videos.forEach(video => {
                observer.observe(video);
            });
        });
    </script>

</body>
</html>
