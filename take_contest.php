<?php
require_once 'config.php';
require_once 'includes/auth.php';

if (!is_logged_in() || !has_role('user')) {
    header("Location: login.php");
    exit;
}

$test_id = isset($_GET['test_id']) ? (int)$_GET['test_id'] : 0;
$user_id = $_SESSION['user_id'];

// Get Test
$test = $db->get_data_by_table('tests', ['id' => $test_id, 'status' => 'active']);
if (!$test) {
    die("Test topilmadi yoki faol emas!");
}

// Check Payment logic
$contest_id = $test['contest_id'];
$contest = $db->get_data_by_table('contests', ['id' => $contest_id]);
if ($contest && (int)$contest['price'] > 0) {
    $check_payment = $db->get_data_by_table('payments', ['user_id' => $user_id, 'contest_id' => $contest_id, 'status' => 'completed']);
    if (!$check_payment) {
        // Not paid
        header("Location: payment.php?contest_id=" . $contest_id);
        exit;
    }
}

// Check if already taken too many times
$taken_results = $db->get_data_by_table_all('test_results', "WHERE user_id = $user_id AND test_id = $test_id");
if (count($taken_results) >= $test['attempts']) {
    echo '<!DOCTYPE html>
    <html lang="uz">
    <head>
        <meta charset="UTF-8">
        <title>Xatolik</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <style>body { background-color: #020617; }</style>
    </head>
    <body>
        <script>
            const Toast = Swal.mixin({
                toast: true,
                position: "top-end",
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                background: "#1e293b",
                color: "#fff"
            });
            Toast.fire({
                icon: "warning",
                title: "Sizdagi barcha urinishlar tugadi!"
            }).then(() => {
                window.location.href = "contest_detail.php?id=' . $test['contest_id'] . '";
            });
        </script>
    </body>
    </html>';
    exit;
}

// Fetch questions
$questions_query = "SELECT q.* FROM questions q JOIN test_questions tq ON q.id = tq.question_id WHERE tq.test_id = $test_id ORDER BY RAND()";
$q_result = $db->query($questions_query);
$questions = [];
if($q_result) {
    while ($row = mysqli_fetch_assoc($q_result)) {
        $q_id = $row['id'];
        
        // Fetch options for this question
        // Har bir urinishda variantlar joylashuvini alohida aralashtiramiz.
        // Brauzer javob harfini emas, option ID sini yuboradi, shuning uchun
        // to'g'ri javob A/B/C/D pozitsiyasi o'zgarsa ham xato hisoblanmaydi.
        $opt_query = "SELECT id, option_text FROM options WHERE question_id = $q_id ORDER BY RAND()";
        $opt_result = $db->query($opt_query);
        $options = [];
        if ($opt_result) {
            while ($opt_row = mysqli_fetch_assoc($opt_result)) {
                $options[] = [
                    'id' => $opt_row['id'],
                    'text' => $opt_row['option_text']
                ];
            }
        }
        
        $questions[] = [
            'id' => $q_id,
            'question_text' => $row['question_text'],
            'image' => $row['image'] ?? null,
            'options' => $options
        ];
    }
}

if (count($questions) == 0) {
    die("Testda savollar mavjud emas!");
}

// Set time per question directly from DB
$time_per_question = (int)$test['time_per_question'];
if ($time_per_question < 1) $time_per_question = 10; // Fallback
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test ishlash - <?php echo htmlspecialchars($test['name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Lottie for animations -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] },
                    colors: {
                        brand: { 500: '#22c55e', 600: '#16a34a' },
                        dark: { 900: '#0f172a', 950: '#020617' }
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #020617; color: #f8fafc; overflow-x: hidden; }
        .glass-panel { background: rgba(15, 23, 42, 0.4); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.05); }
        .option-label { cursor: pointer; transition: all 0.2s; }
        .option-input:checked + .option-box { background: rgba(34, 197, 94, 0.1); border-color: #22c55e; }
        .option-input:checked + .option-box .option-letter { background: #22c55e; color: #020617; }
        
        /* Timer Animation */
        .timer-circle {
            transition: stroke-dashoffset 1s linear;
        }
        
        /* Result Modal Styles */
        .swal2-popup.custom-result-modal {
            background: rgba(15, 23, 42, 0.95) !important;
            backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            border-radius: 2rem !important;
            color: white !important;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5) !important;
        }
        .swal2-title { font-family: 'Outfit', sans-serif !important; font-weight: 900 !important; font-size: 2rem !important; }
        .swal2-html-container { font-family: 'Outfit', sans-serif !important; font-size: 1.1rem !important; }
        
        .result-green { text-shadow: 0 0 20px rgba(34,197,94,0.5); }
        .result-yellow { text-shadow: 0 0 20px rgba(234,179,8,0.5); }
        .result-red { text-shadow: 0 0 20px rgba(239,68,68,0.5); }
        
        .lottie-container { width: 200px; height: 200px; margin: 0 auto; }
    </style>
</head>
<body class="antialiased min-h-screen flex flex-col items-center justify-center relative p-4">

    <!-- Background glow -->
    <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[800px] h-[800px] bg-brand-500/5 rounded-full blur-[120px] pointer-events-none z-0"></div>

    <div id="test-container" class="w-full max-w-3xl z-10 hidden">
        
        <!-- Header: Timer and Progress -->
        <div class="flex items-center justify-between mb-6 sm:mb-8 glass-panel p-3 sm:p-4 rounded-2xl">
            <div class="flex items-center gap-3 sm:gap-4">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-brand-500/20 text-brand-400 flex items-center justify-center font-black text-lg sm:text-xl border border-brand-500/30">
                    <span id="current-q-num">1</span>
                </div>
                <div>
                    <div class="text-[10px] sm:text-xs text-slate-500 font-bold uppercase tracking-widest">Savol</div>
                    <div class="text-xs sm:text-sm font-bold text-white">Jami: <?php echo count($questions); ?> ta</div>
                </div>
            </div>
            
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="text-right">
                    <div class="text-[10px] sm:text-xs text-slate-500 font-bold uppercase tracking-widest">Qolgan vaqt</div>
                    <div id="timer-text" class="text-lg sm:text-xl font-black text-brand-400 font-mono">00:00</div>
                </div>

            </div>
        </div>

        <!-- Question Box -->
        <div class="glass-panel p-5 sm:p-8 rounded-2xl sm:rounded-3xl mb-6 relative">
            <!-- Progress bar top -->
            <div class="absolute top-0 left-0 h-1 bg-white/10 w-full rounded-t-2xl sm:rounded-t-3xl overflow-hidden">
                <div id="timer-progress-bar" class="h-full bg-brand-500 transition-all duration-1000 ease-linear" style="width: 100%"></div>
            </div>
            
            <div id="question-content" class="text-lg sm:text-xl md:text-2xl font-semibold text-white mb-6 sm:mb-8 mt-2">
                <!-- Question text will be injected here -->
            </div>
            
            <div id="question-image" class="mb-8 hidden">
                <img src="" class="max-h-64 rounded-xl border border-white/10 mx-auto" alt="Savol rasmi">
            </div>

            <!-- Options -->
            <div class="space-y-4" id="options-container">
                <!-- Options injected here -->
            </div>
        </div>

        <!-- Next Button -->
        <div class="flex justify-end">
            <button id="btn-next" class="w-full sm:w-auto px-8 py-3 sm:py-4 bg-brand-500 hover:bg-brand-400 text-dark-950 font-bold rounded-xl transition-all flex items-center justify-center shadow-[0_0_20px_rgba(34,197,94,0.3)]">
                Keyingisi <i class="fas fa-arrow-right ml-2"></i>
            </button>
        </div>

    </div>

    <!-- Start Screen -->
    <div id="start-screen" class="w-full max-w-xl z-10 glass-panel p-6 sm:p-10 rounded-2xl sm:rounded-3xl text-center mx-4">
        <div class="w-16 h-16 sm:w-20 sm:h-20 bg-brand-500/20 rounded-full flex items-center justify-center text-brand-400 text-3xl sm:text-4xl mx-auto mb-6">
            <i class="fas fa-rocket"></i>
        </div>
        <h2 class="text-2xl sm:text-3xl font-black text-white mb-4">Tayyormisiz?</h2>
        <p class="text-slate-400 mb-8 text-base sm:text-lg">
            Sizda <b><?php echo count($questions); ?> ta savol</b> bor. Har bir savolga <b><?php echo $time_per_question; ?> soniya</b> vaqt ajratilgan. Vaqt tugasa avtomatik o'tib ketadi. Omomat tilaymiz!
        </p>
        <button id="btn-start" class="w-full py-4 bg-brand-500 hover:bg-brand-400 text-dark-950 font-black text-lg sm:text-xl rounded-2xl shadow-[0_0_30px_rgba(34,197,94,0.4)] hover:shadow-[0_0_40px_rgba(34,197,94,0.6)] transition-all transform hover:-translate-y-1">
            BOSHLASH
        </button>
    </div>

    <!-- Hidden form to store results -->
    <form id="submit-form" action="save_contest_result.php" method="POST" class="hidden">
        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
        <input type="hidden" name="test_id" value="<?php echo $test_id; ?>">
        <input type="hidden" name="answers_json" id="answers_json" value="">
        <input type="hidden" name="presented_questions" value="<?php echo implode(',', array_column($questions, 'id')); ?>">
    </form>

    <script>
        const questions = <?php echo json_encode($questions); ?>;
        const timePerQuestion = <?php echo $time_per_question; ?>;
        
        let currentIndex = 0;
        let timer;
        let timeLeft;
        let userAnswers = {};

        // DOM Elements
        const startScreen = document.getElementById('start-screen');
        const testContainer = document.getElementById('test-container');
        const btnStart = document.getElementById('btn-start');
        const btnNext = document.getElementById('btn-next');
        const timerText = document.getElementById('timer-text');
        
        const timerProgressBar = document.getElementById('timer-progress-bar');
        const currentQNum = document.getElementById('current-q-num');
        const questionContent = document.getElementById('question-content');
        const questionImage = document.getElementById('question-image');
        const optionsContainer = document.getElementById('options-container');
        const submitForm = document.getElementById('submit-form');
        const answersJsonInput = document.getElementById('answers_json');

        btnStart.addEventListener('click', () => {
            startScreen.classList.add('hidden');
            testContainer.classList.remove('hidden');
            testContainer.classList.add('animate-fade-up');
            loadQuestion(currentIndex);
        });

        btnNext.addEventListener('click', () => {
            saveAnswer();
            goToNextQuestion();
        });

        function loadQuestion(index) {
            if (index >= questions.length) {
                finishTest();
                return;
            }

            const q = questions[index];
            currentQNum.innerText = index + 1;
            // progressBar removed
            
            questionContent.innerText = q.question_text;
            
            if (q.image && q.image.trim() !== '') {
                questionImage.classList.remove('hidden');
                questionImage.querySelector('img').src = 'uploads/' + q.image;
            } else {
                questionImage.classList.add('hidden');
            }

            // Build options
            optionsContainer.innerHTML = '';
            q.options.forEach((opt, index) => {
                const letter = String.fromCharCode(65 + index); // A, B, C...
                const optionHtml = `
                    <label class="block option-label group">
                        <input type="radio" name="q_${q.id}" value="${opt.id}" class="hidden option-input">
                        <div class="option-box flex items-center p-3 sm:p-4 rounded-xl border border-white/5 bg-white/5 group-hover:bg-white/10 transition-colors">
                            <div class="option-letter shrink-0 w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-dark-900 border border-white/10 flex items-center justify-center font-bold text-slate-400 mr-3 sm:mr-4 transition-colors">
                                ${letter}
                            </div>
                            <div class="text-slate-300 font-medium text-sm sm:text-base">${opt.text}</div>
                        </div>
                    </label>
                `;
                optionsContainer.insertAdjacentHTML('beforeend', optionHtml);
            });

            // Start timer
            timeLeft = timePerQuestion;
            updateTimerUI();
            clearInterval(timer);
            timer = setInterval(() => {
                timeLeft--;
                updateTimerUI();
                if (timeLeft <= 0) {
                    clearInterval(timer);
                    saveAnswer();
                    goToNextQuestion();
                }
            }, 1000);
            
            // Change button text if last question
            if (index === questions.length - 1) {
                btnNext.innerHTML = 'Yakunlash <i class="fas fa-check ml-2"></i>';
                btnNext.classList.remove('bg-brand-500', 'hover:bg-brand-400');
                btnNext.classList.add('bg-blue-500', 'hover:bg-blue-400', 'shadow-[0_0_20px_rgba(59,130,246,0.3)]');
            }
        }

        function updateTimerUI() {
            let m = Math.floor(timeLeft / 60);
            let s = timeLeft % 60;
            timerText.innerText = (m < 10 ? '0'+m : m) + ':' + (s < 10 ? '0'+s : s);
            
            let percentage = (timeLeft / timePerQuestion) * 100;
            timerProgressBar.style.width = `${percentage}%`;
            
            // Color changing logic
            if (percentage < 25) {
                timerProgressBar.classList.remove('bg-brand-500', 'bg-yellow-500');
                timerProgressBar.classList.add('bg-red-500');
                timerText.classList.remove('text-brand-400');
                timerText.classList.add('text-red-500', 'animate-pulse');
            } else if (percentage < 50) {
                timerProgressBar.classList.remove('bg-brand-500', 'bg-red-500');
                timerProgressBar.classList.add('bg-yellow-500');
                timerText.classList.remove('text-red-500', 'animate-pulse');
                timerText.classList.add('text-brand-400');
            } else {
                timerProgressBar.classList.remove('bg-yellow-500', 'bg-red-500');
                timerProgressBar.classList.add('bg-brand-500');
                timerText.classList.remove('text-red-500', 'animate-pulse');
                timerText.classList.add('text-brand-400');
            }
        }

        function saveAnswer() {
            const q = questions[currentIndex];
            const selected = document.querySelector(`input[name="q_${q.id}"]:checked`);
            userAnswers[q.id] = selected ? selected.value : null;
        }

        function goToNextQuestion() {
            clearInterval(timer);
            currentIndex++;
            loadQuestion(currentIndex);
        }

        function finishTest() {
            testContainer.innerHTML = `
                <div class="glass-panel p-12 rounded-3xl text-center">
                    <div class="animate-spin rounded-full h-16 w-16 border-t-2 border-b-2 border-brand-500 mx-auto mb-6"></div>
                    <h2 class="text-2xl font-bold text-white">Natijalar hisoblanmoqda...</h2>
                </div>
            `;
            
            answersJsonInput.value = JSON.stringify(userAnswers);
            
            // Submit via AJAX
            const formData = new FormData(submitForm);
            
            fetch('save_contest_result.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                showResultModal(data);
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Xatolik', 'Natijani saqlashda xatolik yuz berdi.', 'error');
            });
        }

        function showResultModal(data) {
            let colorClass = '';
            let titleText = '';
            let subtitleText = '';
            let lottieUrl = '';

            const perc = data.percentage;
            const contestId = data.contest_id || 0;
            const testId = data.test_id || 0;

            if (perc >= 80) {
                colorClass = 'text-brand-400 result-green';
                titleText = 'Ajoyib natija! 🏆';
                subtitleText = 'Siz haqiqiy chempionsiz!';
                lottieUrl = 'https://assets2.lottiefiles.com/packages/lf20_touohxv0.json';
            } else if (perc >= 50) {
                colorClass = 'text-yellow-400 result-yellow';
                titleText = 'Yaxshi natija! 👍';
                subtitleText = 'Lekin yanada yuqori cho\'qqilarni zabt eta olasiz!';
                lottieUrl = 'https://assets3.lottiefiles.com/packages/lf20_jmejybvu.json';
            } else {
                colorClass = 'text-red-400 result-red';
                titleText = 'Afsuski... 😔';
                subtitleText = 'Yetarli ball to\'play olmadingiz. Keyingi safar albatta o\'xshaydi!';
                lottieUrl = 'https://assets5.lottiefiles.com/packages/lf20_tl52xzvn.json';
            }

            const contestUrl = contestId ? `contest_detail.php?id=${contestId}` : 'index.php';
            const certUrl = contestId ? `certificate.php?contest_id=${contestId}` : '#';

            Swal.fire({
                customClass: {
                    popup: 'custom-result-modal'
                },
                html: `
                    <div id="lottie-anim" class="lottie-container mb-4"></div>
                    <h2 class="${colorClass} font-black text-4xl mb-2">${perc}%</h2>
                    <p class="text-white font-bold text-xl mb-2">${data.correct_count} ta to'g'ri / ${data.total_questions} ta savol</p>
                    <p class="text-slate-400 text-sm mb-6">${subtitleText}</p>
                    
                    <div class="flex flex-col gap-3">
                        <a href="${certUrl}" class="inline-flex items-center justify-center gap-2 w-full py-4 bg-gradient-to-r from-yellow-500 to-amber-500 hover:from-yellow-400 hover:to-amber-400 text-white font-bold rounded-2xl transition-all shadow-[0_0_20px_rgba(234,179,8,0.3)]">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" /></svg>
                            Sertifikatni ko'rish va yuklab olish
                        </a>
                        <a href="${contestUrl}" class="inline-flex items-center justify-center gap-2 w-full py-4 bg-white/10 hover:bg-white/20 text-white font-bold rounded-2xl transition-all border border-white/20">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12" /></svg>
                            Tanlovga qaytish
                        </a>
                    </div>
                `,
                showConfirmButton: false,
                allowOutsideClick: false,
                didOpen: () => {
                    lottie.loadAnimation({
                        container: document.getElementById('lottie-anim'),
                        renderer: 'svg',
                        loop: true,
                        autoplay: true,
                        path: lottieUrl
                    });
                }
            });
        }
    </script>
</body>
</html>
