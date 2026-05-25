<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Главная - Конференция.РФ</title>
    <style>
        @font-face {
            font-family: 'Roboto';
            src: url('fonts/Roboto-Regular.ttf') format('truetype');
            font-weight: 400;
        }
        @font-face {
            font-family: 'Roboto';
            src: url('fonts/Roboto-Bold.ttf') format('truetype');
            font-weight: 700;
        }
        @font-face {
            font-family: 'Roboto';
            src: url('fonts/Roboto-Light.ttf') format('truetype');
            font-weight: 300;
        }
        :root {
            --gray-dark: #343A40;
            --gray-light: #CED4DA;
            --green: #28A745;
            --white: #FFFFFF;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Roboto', sans-serif;
            background-color: var(--gray-light);
            padding: 80px 20px 80px 20px;
            color: var(--gray-dark);
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: var(--white);
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
        }
        h1 {
            font-size: 36px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 20px;
        }
        .buttons {
            text-align: center;
            margin: 30px 0;
        }
        .buttons a {
            display: inline-block;
            padding: 12px 25px;
            margin: 0 15px;
            text-decoration: none;
            color: var(--white);
            font-weight: 700;
            border-radius: 4px;
            transition: background-color 0.3s;
        }
        .buttons .login { background-color: var(--gray-dark); }
        .buttons .register { background-color: var(--green); }
        .buttons a:hover { opacity: 0.9; }
        .slider-container {
            position: relative;
            width: 100%;
            margin: 20px auto;
            overflow: hidden;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            background: var(--gray-light);
            transition: height 0.3s ease;
        }
        .slider { display: flex; transition: transform 0.5s ease; }
        .slide { min-width: 100%; box-sizing: border-box; }
        .slide img { width: 100%; height: auto; display: block; }
        .slider-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(0,0,0,0.5);
            color: white;
            border: none;
            cursor: pointer;
            padding: 10px 15px;
            font-size: 18px;
            border-radius: 50%;
            z-index: 10;
        }
        .slider-btn.prev { left: 10px; }
        .slider-btn.next { right: 10px; }
        .dots { text-align: center; margin-top: 10px; }
        .dot {
            display: inline-block;
            width: 12px;
            height: 12px;
            margin: 0 5px;
            background-color: var(--gray-light);
            border-radius: 50%;
            cursor: pointer;
        }
        .dot.active { background-color: var(--green); }
        .logo {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 100;
        }
        .logo img { max-height: 50px; width: auto; }
        .social-icons {
            position: fixed;
            bottom: 20px;
            left: 20px;
            z-index: 100;
            display: flex;
            gap: 15px;
        }
        .social-icons {
    position: fixed;
    bottom: 20px;
    left: 20px;
    z-index: 100;
}
.social-img {
    max-width: 120px;  /* или любой нужный размер */
    height: auto;
    display: block;
}
    </style>
</head>
<body>
    <div class="logo">
        <img src="assets/1282150.png" alt="Логотип">
    </div>
    <div class="social-icons">
    <a href="#"><img src="social/soc.png" alt="Соцсети" class="social-img"></a>
</div>

    <div class="container">
        <h1>Бронирование помещений для проведения Всероссийских конференций</h1>

        <div class="slider-container" id="sliderContainer">
            <div class="slider" id="slider">
                <div class="slide"><img src="assets/1679169355_design-pibig-info-p-sovr.jpg" alt="Конференция 1"></div>
                <div class="slide"><img src="images/slide2.jpg" alt="assets/dizayn-interera-co-working-.jpg"></div>
                <div class="slide"><img src="images/slide3.jpg" alt="assets/c522e46c4a9682fdebb.jpg"></div>
                <div class="slide"><img src="images/slide4.jpg" alt="assets/5622ba05cc6857865cfa.jpg"></div>
            </div>
            <button class="slider-btn prev" id="prevBtn">❮</button>
            <button class="slider-btn next" id="nextBtn">❯</button>
            <div class="dots" id="dots"></div>
        </div>

        <div class="buttons">
            <a href="login.php" class="login">Войти</a>
            <a href="register.php" class="register">Регистрация</a>
        </div>
    </div>

    <script>
        const slider = document.getElementById('slider');
        const slides = document.querySelectorAll('.slide');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const dotsContainer = document.getElementById('dots');
        const sliderContainer = document.getElementById('sliderContainer');
        let currentIndex = 0;
        let autoInterval;

        function updateSliderHeight() {
            const activeSlide = slides[currentIndex];
            if (activeSlide) {
                const img = activeSlide.querySelector('img');
                if (img.complete) {
                    sliderContainer.style.height = img.height + 'px';
                } else {
                    img.onload = function() {
                        sliderContainer.style.height = img.height + 'px';
                    };
                }
            }
        }

        function updateSlider() {
            slider.style.transform = `translateX(-${currentIndex * 100}%)`;
            document.querySelectorAll('.dot').forEach((dot, i) => {
                dot.classList.toggle('active', i === currentIndex);
            });
            updateSliderHeight();
        }

        function nextSlide() {
            currentIndex = (currentIndex + 1) % slides.length;
            updateSlider();
            resetAuto();
        }

        function prevSlide() {
            currentIndex = (currentIndex - 1 + slides.length) % slides.length;
            updateSlider();
            resetAuto();
        }

        function resetAuto() {
            clearInterval(autoInterval);
            autoInterval = setInterval(nextSlide, 3000);
        }

        slides.forEach((_, i) => {
            const dot = document.createElement('div');
            dot.classList.add('dot');
            if (i === 0) dot.classList.add('active');
            dot.addEventListener('click', () => {
                currentIndex = i;
                updateSlider();
                resetAuto();
            });
            dotsContainer.appendChild(dot);
        });

        prevBtn.addEventListener('click', prevSlide);
        nextBtn.addEventListener('click', nextSlide);
        autoInterval = setInterval(nextSlide, 3000);
        window.addEventListener('load', updateSliderHeight);
        window.addEventListener('resize', updateSliderHeight);
    </script>
</body>
</html>