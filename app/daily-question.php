<?php
declare(strict_types=1);

function ensureDailyQuestionAccount(PDO $db): int {
    try {
        $q = $db->prepare('SELECT id,system_account FROM users WHERE username=? LIMIT 1');
        $q->execute(['question']);
        $found = $q->fetch();
        if ($found) {
            if ((int)($found['system_account'] ?? 0) !== 1) {
                
                error_log('Ryu Daily Question account conflict: @question already exists as a non-system account.');
                return 0;
            }
            $id = (int)$found['id'];
            $db->prepare('UPDATE users SET verified=1,private_account=0 WHERE id=? AND system_account=1 AND (verified<>1 OR private_account<>0)')->execute([$id]);
            return $id;
        }
        $unusablePassword = bin2hex(random_bytes(32));
        $db->prepare('INSERT INTO users(username,password_hash,display_name,bio,role,verified,system_account,language) VALUES(?,?,?,?,?,?,?,?)')
           ->execute(['question',password_hash($unusablePassword,PASSWORD_DEFAULT),'Question','حساب رسمی سؤال روز در Ryu.','user',1,1,'fa']);
        return (int)$db->lastInsertId();
    } catch (Throwable $accountError) {
        error_log('Ryu Daily Question account initialization failed: '.$accountError->getMessage());
        return 0;
    }
}

function dailyQuestionSeedBank(): array {
    $raw = <<<'RYU_QUESTION_BANK'
[
    {
        "id": "question-001",
        "type": "poll",
        "question": "برای شروع یک روز آزاد، کدام برنامه جذاب‌تر است؟",
        "options": [
            "قدم‌زدن در فضای سبز",
            "ماندن در خانه و استراحت",
            "دیدار با دوستان",
            "ساختن یا یادگرفتن چیزی"
        ]
    },
    {
        "id": "question-002",
        "type": "comment",
        "question": "چه کتاب، فیلم یا بازی‌ای مدتی بعد از تمام‌شدنش هنوز در ذهنت مانده است؟ چه چیزی باعث ماندگاری‌اش شد؟"
    },
    {
        "id": "question-003",
        "type": "poll",
        "question": "در یک داستان، کدام ویژگی زودتر توجهت را جلب می‌کند؟",
        "options": [
            "جهان‌سازی",
            "شخصیت‌پردازی",
            "معما و راز",
            "فضاسازی و حال‌وهوا"
        ]
    },
    {
        "id": "question-004",
        "type": "comment",
        "question": "یک مهارت کوچک که دوست داری در ماه آینده بهترش کنی چیست؟"
    },
    {
        "id": "question-005",
        "type": "poll",
        "question": "برای یادگرفتن یک مهارت تازه کدام روش را ترجیح می‌دهی؟",
        "options": [
            "آموزش قدم‌به‌قدم",
            "آزمایش و تجربه",
            "پروژهٔ واقعی",
            "مطالعه و یادداشت‌برداری"
        ]
    },
    {
        "id": "question-006",
        "type": "comment",
        "question": "به نظرت یک شخصیت داستانی از چه زمانی واقعاً قابل‌باور می‌شود؟"
    },
    {
        "id": "question-007",
        "type": "poll",
        "question": "کدام مکان برای فکرکردن و تمرکز مناسب‌تر است؟",
        "options": [
            "کتابخانهٔ آرام",
            "کافهٔ خلوت",
            "پارک یا طبیعت",
            "اتاق شخصی"
        ]
    },
    {
        "id": "question-008",
        "type": "comment",
        "question": "اگر بتوانی یک گوشهٔ دنج برای خودت طراحی کنی، چه چیزهایی در آن می‌گذاری؟"
    },
    {
        "id": "question-009",
        "type": "poll",
        "question": "وقتی با یک مسئلهٔ دشوار روبه‌رو می‌شوی، معمولاً چه می‌کنی؟",
        "options": [
            "تقسیمش می‌کنم به بخش‌های کوچک",
            "اول درباره‌اش تحقیق می‌کنم",
            "چند راه مختلف را امتحان می‌کنم",
            "با کسی مشورت می‌کنم"
        ]
    },
    {
        "id": "question-010",
        "type": "comment",
        "question": "آخرین باری که نظرت دربارهٔ یک موضوع عوض شد، چه چیزی باعث تغییرش شد؟"
    },
    {
        "id": "question-011",
        "type": "poll",
        "question": "کدام نوع محتوا را بیشتر در Ryu دنبال می‌کنی؟",
        "options": [
            "تجربه‌ها و روایت‌ها",
            "بحث و گفت‌وگو",
            "هنر و طراحی",
            "فناوری و برنامه‌نویسی"
        ]
    },
    {
        "id": "question-012",
        "type": "comment",
        "question": "چه ویژگی‌ای باعث می‌شود به یک منبع یا نویسنده اعتماد کنی؟"
    },
    {
        "id": "question-013",
        "type": "poll",
        "question": "اگر قرار باشد یک سفر کوتاه بروی، کدام مقصد را انتخاب می‌کنی؟",
        "options": [
            "شهر تاریخی",
            "جنگل و کوهستان",
            "ساحل و دریا",
            "شهری تازه و ناشناخته"
        ]
    },
    {
        "id": "question-014",
        "type": "comment",
        "question": "یک عادت ساده که به بهترشدن روزت کمک می‌کند چیست؟"
    },
    {
        "id": "question-015",
        "type": "poll",
        "question": "در یک بازی، کدام بخش برایت مهم‌تر است؟",
        "options": [
            "داستان و انتخاب‌ها",
            "اکتشاف و کشف رازها",
            "سیستم پیشرفت",
            "فضاسازی و موسیقی"
        ]
    },
    {
        "id": "question-016",
        "type": "comment",
        "question": "چه موضوعی هست که همیشه می‌خواستی درباره‌اش بیشتر بدانی اما هنوز فرصت نکرده‌ای؟"
    },
    {
        "id": "question-017",
        "type": "poll",
        "question": "برای ثبت ایده‌ها کدام روش را بیشتر می‌پسندی؟",
        "options": [
            "دفتر کاغذی",
            "یادداشت گوشی",
            "یادداشت صوتی",
            "ذهنی نگه‌داشتن تا زمان اجرا"
        ]
    },
    {
        "id": "question-018",
        "type": "comment",
        "question": "به نظرت یک گفت‌وگوی خوب چه تفاوتی با صرفاً ردوبدل‌کردن پیام دارد؟"
    },
    {
        "id": "question-019",
        "type": "poll",
        "question": "کدام نوع گفت‌وگو را بیشتر دوست داری؟",
        "options": [
            "کوتاه و مستقیم",
            "عمیق و مفصل",
            "آرام و روزمره",
            "بحث همراه با دیدگاه‌های متفاوت"
        ]
    },
    {
        "id": "question-020",
        "type": "comment",
        "question": "اگر قرار بود یک روز را بدون برنامه بگذرانی، دوست داشتی چه اتفاقی بیفتد؟"
    },
    {
        "id": "question-021",
        "type": "poll",
        "question": "در انتخاب یک کتاب، اول به چه چیزی توجه می‌کنی؟",
        "options": [
            "موضوع و ایده",
            "نویسنده",
            "معرفی و نقدها",
            "چند صفحهٔ اول"
        ]
    },
    {
        "id": "question-022",
        "type": "comment",
        "question": "کدام مکان واقعی یا خیالی را برای چند ساعت سکوت انتخاب می‌کنی؟"
    },
    {
        "id": "question-023",
        "type": "poll",
        "question": "کدام زمان روز را بیشتر دوست داری؟",
        "options": [
            "صبح زود",
            "میانهٔ روز",
            "غروب",
            "آخر شب"
        ]
    },
    {
        "id": "question-024",
        "type": "comment",
        "question": "چه چیزی یک پایان باز را برایت رضایت‌بخش می‌کند؟"
    },
    {
        "id": "question-025",
        "type": "poll",
        "question": "برای تماشای فیلم یا سریال کدام فضا را ترجیح می‌دهی؟",
        "options": [
            "تنهایی و سکوت",
            "با یک دوست",
            "جمع کوچک",
            "فرقی ندارد"
        ]
    },
    {
        "id": "question-026",
        "type": "comment",
        "question": "یک اثر هنری یا داستانی را که دوست داری دوباره تجربه کنی معرفی کن و دلیلش را بگو."
    },
    {
        "id": "question-027",
        "type": "poll",
        "question": "اگر بتوانی یک چیز را در محله‌ات بهتر کنی، کدام را انتخاب می‌کنی؟",
        "options": [
            "فضای سبز",
            "کتابخانه یا فضای فرهنگی",
            "مسیر پیاده‌روی",
            "امکانات ورزشی"
        ]
    },
    {
        "id": "question-028",
        "type": "comment",
        "question": "وقتی ایده‌ای تازه داری، چطور آن را از ذهن به یک کار واقعی تبدیل می‌کنی؟"
    },
    {
        "id": "question-029",
        "type": "poll",
        "question": "در یک اثر هنری بیشتر چه چیزی برایت ماندگار می‌شود؟",
        "options": [
            "ایدهٔ اصلی",
            "جزئیات و نمادها",
            "حس و اتمسفر",
            "شیوهٔ اجرا"
        ]
    },
    {
        "id": "question-030",
        "type": "comment",
        "question": "به نظرت چه چیزی یک دوستی آنلاین را قابل‌اعتماد می‌کند؟"
    },
    {
        "id": "question-031",
        "type": "poll",
        "question": "وقتی برنامه‌ات به‌هم می‌ریزد، چه واکنشی داری؟",
        "options": [
            "برنامه را از نو می‌چینم",
            "با شرایط جدید هماهنگ می‌شوم",
            "فقط مهم‌ترین کار را انجام می‌دهم",
            "کمی فاصله می‌گیرم و بعد ادامه می‌دهم"
        ]
    },
    {
        "id": "question-032",
        "type": "comment",
        "question": "اگر می‌توانستی یک قابلیت مفید به Ryu اضافه کنی، چه بود و چه مشکلی را حل می‌کرد؟"
    },
    {
        "id": "question-033",
        "type": "poll",
        "question": "برای یک پروژهٔ گروهی کدام نقش را ترجیح می‌دهی؟",
        "options": [
            "ایده‌پردازی",
            "برنامه‌ریزی",
            "اجرا و ساخت",
            "بررسی و بهبود"
        ]
    },
    {
        "id": "question-034",
        "type": "comment",
        "question": "چه نوع پرسشی معمولاً باعث می‌شود عمیق‌تر فکر کنی؟"
    },
    {
        "id": "question-035",
        "type": "poll",
        "question": "کدام ویژگی یک فضای آنلاین را مفیدتر می‌کند؟",
        "options": [
            "گفت‌وگوی محترمانه",
            "جست‌وجوی خوب",
            "محتوای باکیفیت",
            "کنترل و تنظیمات مناسب"
        ]
    },
    {
        "id": "question-036",
        "type": "comment",
        "question": "یک چیزی که قبلاً ساده به نظر می‌رسید اما بعداً پیچیده‌تر از تصورت شد چیست؟"
    },
    {
        "id": "question-037",
        "type": "poll",
        "question": "برای استراحت کوتاه کدام کار را انتخاب می‌کنی؟",
        "options": [
            "چند دقیقه قدم‌زدن",
            "گوش‌دادن به موسیقی",
            "خواندن چند صفحه",
            "دورشدن از صفحه‌نمایش"
        ]
    },
    {
        "id": "question-038",
        "type": "comment",
        "question": "در یک داستان، چه جزئیاتی باعث می‌شود جهان آن زنده و واقعی به نظر برسد؟"
    },
    {
        "id": "question-039",
        "type": "poll",
        "question": "در یک معما بیشتر از چه چیزی لذت می‌بری؟",
        "options": [
            "سرنخ‌های پنهان",
            "پیچش غیرمنتظره",
            "استدلال منطقی",
            "برداشت‌های چندگانه"
        ]
    },
    {
        "id": "question-040",
        "type": "comment",
        "question": "بهترین راهی که برای مرتب‌کردن ذهن و ایده‌هایت پیدا کرده‌ای چیست؟"
    },
    {
        "id": "question-041",
        "type": "poll",
        "question": "کدام آب‌وهوا را بیشتر می‌پسندی؟",
        "options": [
            "بارانی و خنک",
            "آفتابی و ملایم",
            "ابری و آرام",
            "برفی و سرد"
        ]
    },
    {
        "id": "question-042",
        "type": "comment",
        "question": "اگر یک روز کامل برای یادگیری داشتی، دوست داشتی چه چیزی یاد بگیری؟"
    },
    {
        "id": "question-043",
        "type": "poll",
        "question": "اگر یک روز کامل برای ساختن چیزی داشته باشی، چه می‌سازی؟",
        "options": [
            "یک اثر هنری",
            "یک برنامه یا وب‌سایت",
            "یک داستان",
            "یک وسیلهٔ کاربردی"
        ]
    },
    {
        "id": "question-044",
        "type": "comment",
        "question": "کدام صدای محیطی برایت آرامش‌بخش یا خاطره‌انگیز است؟"
    },
    {
        "id": "question-045",
        "type": "poll",
        "question": "برای پیدا کردن یک موضوع تازه کدام راه را انتخاب می‌کنی؟",
        "options": [
            "جست‌وجوی اینترنتی",
            "پرسیدن از دیگران",
            "کتاب و مقاله",
            "اتفاقی با موضوعی جالب روبه‌رو می‌شوم"
        ]
    },
    {
        "id": "question-046",
        "type": "comment",
        "question": "یک پرسش دربارهٔ آینده که هنوز جواب روشنی برایش نداری چیست؟"
    },
    {
        "id": "question-047",
        "type": "poll",
        "question": "در یک شخصیت داستانی کدام تضاد جذاب‌تر است؟",
        "options": [
            "قدرت و تردید",
            "منطق و احساس",
            "آرمان و واقعیت",
            "ظاهر آرام و ذهن پیچیده"
        ]
    },
    {
        "id": "question-048",
        "type": "comment",
        "question": "چه چیزی باعث می‌شود یک مکان را بعد از مدت‌ها فراموش نکنی؟"
    },
    {
        "id": "question-049",
        "type": "poll",
        "question": "برای نگهداری خاطره‌ها کدام روش را دوست داری؟",
        "options": [
            "عکس",
            "نوشتن",
            "اشیای یادگاری",
            "ثبت‌نکردن و سپردن به حافظه"
        ]
    },
    {
        "id": "question-050",
        "type": "comment",
        "question": "به نظرت کدام اشتباه در یک پروژه می‌تواند به یادگیری مفیدی تبدیل شود؟"
    },
    {
        "id": "question-051",
        "type": "poll",
        "question": "کدام نوع فعالیت جمعی برایت جذاب‌تر است؟",
        "options": [
            "بازی فکری",
            "گفت‌وگوی موضوعی",
            "ساخت یک پروژه",
            "بازدید یا گردش"
        ]
    },
    {
        "id": "question-052",
        "type": "comment",
        "question": "اگر قرار باشد یک داستان کوتاه دربارهٔ یک مکان بنویسی، مکانش کجاست؟"
    },
    {
        "id": "question-053",
        "type": "poll",
        "question": "در یک اپلیکیشن جدید، اول کدام ویژگی را بررسی می‌کنی؟",
        "options": [
            "سادگی رابط",
            "سرعت",
            "امکانات",
            "حریم خصوصی"
        ]
    },
    {
        "id": "question-054",
        "type": "comment",
        "question": "چه چیزی در یک شخصیت منفی می‌تواند او را پیچیده و جالب کند؟"
    },
    {
        "id": "question-055",
        "type": "poll",
        "question": "برای مطالعه کدام قالب را ترجیح می‌دهی؟",
        "options": [
            "کتاب چاپی",
            "کتاب الکترونیکی",
            "مقاله و وب‌سایت",
            "ویدئوی آموزشی"
        ]
    },
    {
        "id": "question-056",
        "type": "comment",
        "question": "یک تجربهٔ کوچک که نگاهت را به یک موضوع تغییر داد تعریف کن."
    },
    {
        "id": "question-057",
        "type": "poll",
        "question": "اگر قرار باشد یک موضوع را عمیق یاد بگیری، کدام را انتخاب می‌کنی؟",
        "options": [
            "روان‌شناسی و رفتار",
            "علم و طبیعت",
            "هنر و ادبیات",
            "فناوری و مهندسی"
        ]
    },
    {
        "id": "question-058",
        "type": "comment",
        "question": "برای تو تفاوت میان تنهاییِ دلخواه و خلوتِ ناخواسته چیست؟"
    },
    {
        "id": "question-059",
        "type": "poll",
        "question": "در یک شهر ایده‌آل کدام ویژگی اولویت دارد؟",
        "options": [
            "حمل‌ونقل عمومی خوب",
            "پارک و فضای سبز",
            "امنیت و آرامش",
            "امکانات فرهنگی"
        ]
    },
    {
        "id": "question-060",
        "type": "comment",
        "question": "چه چیزی باعث می‌شود یک اپلیکیشن را هر روز با رضایت باز کنی؟"
    },
    {
        "id": "question-061",
        "type": "poll",
        "question": "کدام نوع پایان داستان را بیشتر می‌پسندی؟",
        "options": [
            "پایان قطعی و روشن",
            "پایان باز اما معنادار",
            "پایان تلخ و واقع‌گرا",
            "پایانی که همه‌چیز را از نو معنا کند"
        ]
    },
    {
        "id": "question-062",
        "type": "comment",
        "question": "اگر می‌توانستی یک سؤال از نسخهٔ ده سال بعد خودت بپرسی، چه می‌پرسیدی؟"
    },
    {
        "id": "question-063",
        "type": "poll",
        "question": "وقتی ایده‌ای به ذهنت می‌رسد، معمولاً چه می‌کنی؟",
        "options": [
            "همان لحظه یادداشت می‌کنم",
            "درباره‌اش بیشتر فکر می‌کنم",
            "نمونهٔ اولیه می‌سازم",
            "با دیگران مطرح می‌کنم"
        ]
    },
    {
        "id": "question-064",
        "type": "comment",
        "question": "یک موضوع که دوست داری درباره‌اش با افراد مختلف گفت‌وگو کنی چیست؟"
    },
    {
        "id": "question-065",
        "type": "poll",
        "question": "کدام سبک طراحی را بیشتر می‌پسندی؟",
        "options": [
            "مینیمال و ساده",
            "تیره و پرجزئیات",
            "رنگی و پرانرژی",
            "کلاسیک و متعادل"
        ]
    },
    {
        "id": "question-066",
        "type": "comment",
        "question": "در یک اثر داستانی، کدام نوع تناقض اخلاقی برایت جذاب‌تر است؟"
    },
    {
        "id": "question-067",
        "type": "poll",
        "question": "برای انتخاب موسیقی بیشتر به چه چیزی توجه می‌کنی؟",
        "options": [
            "ملودی",
            "متن",
            "ریتم",
            "حسی که ایجاد می‌کند"
        ]
    },
    {
        "id": "question-068",
        "type": "comment",
        "question": "چه چیزی کمک می‌کند بعد از وقفه دوباره به یک کار نیمه‌تمام برگردی؟"
    },
    {
        "id": "question-069",
        "type": "poll",
        "question": "کدام بخش یک سفر بیشتر در خاطرت می‌ماند؟",
        "options": [
            "مسیر و مناظر",
            "آدم‌هایی که می‌بینی",
            "اتفاق‌های غیرمنتظره",
            "مقصد و مکان‌ها"
        ]
    },
    {
        "id": "question-070",
        "type": "comment",
        "question": "به نظرت یک جامعهٔ آنلاین چطور می‌تواند هم فعال باشد و هم آرامش اعضایش را حفظ کند؟"
    },
    {
        "id": "question-071",
        "type": "poll",
        "question": "اگر یک مهارت را فوراً به دست می‌آوردی، کدام بود؟",
        "options": [
            "زبان تازه",
            "طراحی و تصویرسازی",
            "برنامه‌نویسی",
            "موسیقی"
        ]
    },
    {
        "id": "question-072",
        "type": "comment",
        "question": "یک مکان یا منظره که دوست داری روزی از نزدیک ببینی توصیف کن."
    },
    {
        "id": "question-073",
        "type": "poll",
        "question": "در یک بحث اختلاف‌نظر، چه چیزی برایت مهم‌تر است؟",
        "options": [
            "دلیل و شواهد",
            "شنیدن تجربهٔ طرف مقابل",
            "رسیدن به راه‌حل",
            "درک تفاوت دیدگاه‌ها"
        ]
    },
    {
        "id": "question-074",
        "type": "comment",
        "question": "کدام جزئیات کوچک در طراحی رابط کاربری معمولاً بیشتر از چیزی که فکر می‌کنیم اهمیت دارند؟"
    },
    {
        "id": "question-075",
        "type": "poll",
        "question": "برای نظم‌دادن به کارها کدام ابزار را ترجیح می‌دهی؟",
        "options": [
            "فهرست ساده",
            "تقویم",
            "یادآور",
            "برنامه‌ریزی ذهنی"
        ]
    },
    {
        "id": "question-076",
        "type": "comment",
        "question": "چه چیزی باعث می‌شود یک آموزش را تا انتها دنبال کنی؟"
    },
    {
        "id": "question-077",
        "type": "poll",
        "question": "کدام نوع محتوای کوتاه را بیشتر می‌خوانی؟",
        "options": [
            "نکتهٔ آموزشی",
            "داستان کوتاه",
            "نظر شخصی",
            "پرسش و نظرسنجی"
        ]
    },
    {
        "id": "question-078",
        "type": "comment",
        "question": "اگر بتوانی یک موضوع را برای همهٔ کاربران Ryu توضیح بدهی، چه موضوعی را انتخاب می‌کنی؟"
    },
    {
        "id": "question-079",
        "type": "poll",
        "question": "اگر یک فضای عمومی جدید ساخته شود، چه چیزی در آن لازم است؟",
        "options": [
            "نیمکت و سایه",
            "کتاب و مطالعه",
            "بازی و سرگرمی",
            "فضای آرام برای کار"
        ]
    },
    {
        "id": "question-080",
        "type": "comment",
        "question": "به نظرت یک تصمیم خوب را باید با نتیجه سنجید یا با اطلاعاتی که هنگام تصمیم‌گیری داشتیم؟"
    },
    {
        "id": "question-081",
        "type": "poll",
        "question": "کدام عامل باعث می‌شود یک شخصیت قابل‌باورتر باشد؟",
        "options": [
            "انگیزهٔ روشن",
            "تناقض‌های انسانی",
            "پیامد انتخاب‌ها",
            "تغییر تدریجی رفتار"
        ]
    },
    {
        "id": "question-082",
        "type": "comment",
        "question": "چه چیزی باعث می‌شود از یک اثر هنری برداشت شخصی و متفاوتی داشته باشی؟"
    },
    {
        "id": "question-083",
        "type": "poll",
        "question": "برای حل اختلاف در یک گروه کدام روش را ترجیح می‌دهی؟",
        "options": [
            "گفت‌وگوی مستقیم",
            "قانون و توافق قبلی",
            "میانجی بی‌طرف",
            "تقسیم مسئولیت‌ها"
        ]
    },
    {
        "id": "question-084",
        "type": "comment",
        "question": "یک ایدهٔ ساده برای بهترشدن محله یا شهر خودت چیست؟"
    },
    {
        "id": "question-085",
        "type": "poll",
        "question": "چه چیزی یک روز معمولی را برایت جالب‌تر می‌کند؟",
        "options": [
            "یادگیری یک چیز تازه",
            "دیدار با یک نفر",
            "پیشرفت در یک کار",
            "اتفاق کوچک غیرمنتظره"
        ]
    },
    {
        "id": "question-086",
        "type": "comment",
        "question": "وقتی چند کار هم‌زمان داری، چطور تصمیم می‌گیری از کدام شروع کنی؟"
    },
    {
        "id": "question-087",
        "type": "poll",
        "question": "کدام محیط برای کار طولانی مناسب‌تر است؟",
        "options": [
            "میز خلوت در خانه",
            "کتابخانه",
            "فضای کار اشتراکی",
            "کافهٔ کم‌سروصدا"
        ]
    },
    {
        "id": "question-088",
        "type": "comment",
        "question": "کدام سؤال را دوست داری بیشتر از دیگران بشنوی؟"
    },
    {
        "id": "question-089",
        "type": "poll",
        "question": "در یک وب‌سایت اجتماعی کدام قابلیت را مفیدتر می‌دانی؟",
        "options": [
            "فهرست‌های ذخیره‌شده",
            "گفت‌وگوی موضوعی",
            "جست‌وجوی دقیق",
            "کنترل نمایش محتوا"
        ]
    },
    {
        "id": "question-090",
        "type": "comment",
        "question": "اگر یک روز فرصت داشتی پشت‌صحنهٔ ساخت یک اثر را ببینی، کدام اثر را انتخاب می‌کردی؟"
    },
    {
        "id": "question-091",
        "type": "poll",
        "question": "وقتی چیزی را نمی‌دانی، معمولاً از کجا شروع می‌کنی؟",
        "options": [
            "جست‌وجوی سریع",
            "منبع آموزشی معتبر",
            "پرسیدن از فرد آگاه",
            "آزمایش و مشاهده"
        ]
    },
    {
        "id": "question-092",
        "type": "comment",
        "question": "چه چیزی می‌تواند یک شخصیت کم‌حرف را بدون توضیح مستقیم، عمیق نشان دهد؟"
    },
    {
        "id": "question-093",
        "type": "poll",
        "question": "در یک داستان معمایی ترجیح می‌دهی سرنخ‌ها چگونه ارائه شوند؟",
        "options": [
            "از ابتدا قابل‌تشخیص",
            "پراکنده و تدریجی",
            "از زاویهٔ دید چند شخصیت",
            "با اطلاعات ناقص و گمراه‌کننده"
        ]
    },
    {
        "id": "question-094",
        "type": "comment",
        "question": "یک موضوع که درباره‌اش دیدگاه عمومی با تجربهٔ شخصی تو فرق دارد چیست؟"
    },
    {
        "id": "question-095",
        "type": "poll",
        "question": "کدام نوع یادگیری را بهتر به خاطر می‌سپاری؟",
        "options": [
            "دیدن نمونه",
            "انجام‌دادن",
            "شنیدن توضیح",
            "خواندن و نوشتن"
        ]
    },
    {
        "id": "question-096",
        "type": "comment",
        "question": "برای تو «پیشرفت» در یک مهارت چه معنایی دارد؟"
    },
    {
        "id": "question-097",
        "type": "poll",
        "question": "اگر یک روز بدون اینترنت داشته باشی، بیشتر چه می‌کنی؟",
        "options": [
            "کتاب و نوشتن",
            "قدم‌زدن و بیرون‌رفتن",
            "کارهای عقب‌افتاده",
            "استراحت و سرگرمی آفلاین"
        ]
    },
    {
        "id": "question-098",
        "type": "comment",
        "question": "کدام بخش از فرایند خلاقیت برایت دشوارتر است: شروع، ادامه‌دادن یا تمام‌کردن؟ چرا؟"
    },
    {
        "id": "question-099",
        "type": "poll",
        "question": "کدام موضوع برای یک گفت‌وگوی جمعی مناسب‌تر است؟",
        "options": [
            "کتاب و فیلم",
            "تجربه‌های روزمره",
            "علم و فناوری",
            "ایده‌های عجیب و فرضی"
        ]
    },
    {
        "id": "question-100",
        "type": "comment",
        "question": "اگر بتوانی یک قانون نانوشته در اینترنت را تغییر دهی، چه چیزی را تغییر می‌دهی؟"
    },
    {
        "id": "question-101",
        "type": "poll",
        "question": "در یک بازی اکتشافی، چه چیزی تو را به ادامه‌دادن ترغیب می‌کند؟",
        "options": [
            "مکان‌های ناشناخته",
            "داستان پنهان",
            "جمع‌آوری و ساخت",
            "چالش‌های محیطی"
        ]
    },
    {
        "id": "question-102",
        "type": "comment",
        "question": "چه چیزی باعث می‌شود یک بحث دشوار همچنان محترمانه و مفید باقی بماند؟"
    },
    {
        "id": "question-103",
        "type": "poll",
        "question": "کدام شکل از بازخورد را ترجیح می‌دهی؟",
        "options": [
            "صریح و کوتاه",
            "جزئی و همراه مثال",
            "خصوصی و دونفره",
            "امتیاز و معیار مشخص"
        ]
    },
    {
        "id": "question-104",
        "type": "comment",
        "question": "یک وسیله یا ابزار ساده که استفاده از آن زندگی روزمره‌ات را راحت‌تر کرده معرفی کن."
    },
    {
        "id": "question-105",
        "type": "poll",
        "question": "برای شروع یک عادت تازه چه چیزی بیشتر کمک می‌کند؟",
        "options": [
            "یادآور ثابت",
            "هدف کوچک",
            "همراهی یک دوست",
            "ثبت روند پیشرفت"
        ]
    },
    {
        "id": "question-106",
        "type": "comment",
        "question": "به نظرت چرا بعضی داستان‌ها با وجود سادگی، تأثیر عمیقی می‌گذارند؟"
    },
    {
        "id": "question-107",
        "type": "poll",
        "question": "چه چیزی باعث می‌شود یک مکان حس آرامش بدهد؟",
        "options": [
            "نور ملایم",
            "صدای طبیعت",
            "خلوتی",
            "نظم و سادگی"
        ]
    },
    {
        "id": "question-108",
        "type": "comment",
        "question": "اگر قرار بود یک مجموعهٔ موضوعی در Ryu راه بیندازی، دربارهٔ چه چیزی بود؟"
    },
    {
        "id": "question-109",
        "type": "poll",
        "question": "کدام نوع محتوا بیشتر ارزش ذخیره‌کردن دارد؟",
        "options": [
            "آموزش کاربردی",
            "نقل تجربه",
            "ایدهٔ خلاقانه",
            "بحثی با دیدگاه‌های مختلف"
        ]
    },
    {
        "id": "question-110",
        "type": "comment",
        "question": "چه چیزی را دوست داری در آینده بیشتر تجربه کنی؟"
    },
    {
        "id": "question-111",
        "type": "poll",
        "question": "در انتخاب یک محصول دیجیتال کدام معیار مهم‌تر است؟",
        "options": [
            "امنیت و حریم خصوصی",
            "سادگی استفاده",
            "قابلیت‌ها",
            "پشتیبانی و به‌روزرسانی"
        ]
    },
    {
        "id": "question-112",
        "type": "comment",
        "question": "یک اشتباه رایج در یادگیری که خودت هم تجربه‌اش کرده‌ای چیست؟"
    },
    {
        "id": "question-113",
        "type": "poll",
        "question": "کدام نوع روایت را بیشتر دنبال می‌کنی؟",
        "options": [
            "اول‌شخص",
            "سوم‌شخص نزدیک به شخصیت",
            "چند زاویهٔ دید",
            "روایت غیرخطی"
        ]
    },
    {
        "id": "question-114",
        "type": "comment",
        "question": "به نظرت تفاوت یک سؤال خوب با یک سؤال معمولی چیست؟"
    },
    {
        "id": "question-115",
        "type": "poll",
        "question": "برای گذراندن یک عصر آرام کدام را انتخاب می‌کنی؟",
        "options": [
            "مطالعه",
            "تماشای یک اثر",
            "نقاشی یا ساختن",
            "قدم‌زدن"
        ]
    },
    {
        "id": "question-116",
        "type": "comment",
        "question": "کدام نوع سکوت برایت معنادارتر است و چرا؟"
    },
    {
        "id": "question-117",
        "type": "poll",
        "question": "اگر بخواهی یک موضوع را به دیگران آموزش بدهی، کدام شیوه را انتخاب می‌کنی؟",
        "options": [
            "نمونهٔ عملی",
            "توضیح تصویری",
            "متن مرحله‌به‌مرحله",
            "پرسش و پاسخ"
        ]
    },
    {
        "id": "question-118",
        "type": "comment",
        "question": "اگر بتوانی یک روز را در هر دورهٔ تاریخی بگذرانی، کدام دوره را انتخاب می‌کنی و چرا؟"
    },
    {
        "id": "question-119",
        "type": "poll",
        "question": "کدام ویژگی یک انجمن آنلاین را ماندگارتر می‌کند؟",
        "options": [
            "اعضای فعال",
            "موضوع‌های متنوع",
            "مدیریت منصفانه",
            "فضای امن و محترمانه"
        ]
    },
    {
        "id": "question-120",
        "type": "comment",
        "question": "چه چیزی باعث می‌شود به یک ایدهٔ اولیه فرصت رشد بدهی؟"
    }
]
RYU_QUESTION_BANK;
    $bank = json_decode($raw,true);
    return is_array($bank) ? $bank : [];
}

function dailyQuestionDefaultData(): array {
    return [
        'version'=>2,
        'timezone'=>'Asia/Tehran',
        'publish_time'=>'10:00',
        'next_index'=>0,
        'question_bank'=>dailyQuestionSeedBank(),
        'published'=>[]
    ];
}

function dailyQuestionAtomicWrite(string $path, array $data): bool {
    $json = json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
    if (!is_string($json)) return false;
    $tmp = $path.'.tmp.'.bin2hex(random_bytes(6));
    $handle = @fopen($tmp,'xb');
    if (!$handle) return false;
    $written = 0;
    $length = strlen($json);
    while ($written < $length) {
        $n = @fwrite($handle,substr($json,$written));
        if (!is_int($n) || $n < 1) { $written = -1; break; }
        $written += $n;
    }
    @fflush($handle);
    @fclose($handle);
    if ($written !== $length || !@rename($tmp,$path)) {
        @unlink($tmp);
        return false;
    }
    @chmod($path,0600);
    return true;
}

function dailyQuestionReadStore(string $path): array {
    if (!is_file($path)) {
        $initial = dailyQuestionDefaultData();
        if (!dailyQuestionAtomicWrite($path,$initial)) error_log('Ryu Daily Question JSON store could not be created.');
        return $initial;
    }
    @chmod($path,0600);
    $raw = @file_get_contents($path);
    $data = is_string($raw) ? json_decode($raw,true) : null;
    if (!is_array($data) || !is_array($data['question_bank'] ?? null)) {
        error_log('Ryu Daily Question JSON store is invalid; preserving a backup and restoring defaults.');
        $backup = $path.'.invalid.'.gmdate('YmdHis');
        @rename($path,$backup);
        $data = dailyQuestionDefaultData();
        dailyQuestionAtomicWrite($path,$data);
        return $data;
    }
    $defaults = dailyQuestionDefaultData();
    $changed = false;
    if ((int)($data['version'] ?? 0) < 2) { $data['version'] = 2; $changed = true; }
    if (!isset($data['timezone']) || !is_string($data['timezone']) || !in_array($data['timezone'],timezone_identifiers_list(),true)) { $data['timezone'] = $defaults['timezone']; $changed = true; }
    if (!isset($data['publish_time']) || !is_string($data['publish_time']) || !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/',$data['publish_time'])) { $data['publish_time'] = '10:00'; $changed = true; }
    if (!isset($data['next_index']) || !is_numeric($data['next_index'])) { $data['next_index'] = 0; $changed = true; }
    if (!is_array($data['published'] ?? null)) { $data['published'] = []; $changed = true; }
    $existingBank = array_slice(array_values($data['question_bank']),0,500);
    $knownIds = [];
    foreach ($existingBank as $existingEntry) {
        if (is_array($existingEntry) && isset($existingEntry['id']) && is_string($existingEntry['id'])) $knownIds[$existingEntry['id']] = true;
    }
    foreach ($defaults['question_bank'] as $seedEntry) {
        $seedId = (string)($seedEntry['id'] ?? '');
        if ($seedId !== '' && !isset($knownIds[$seedId]) && count($existingBank) < 500) {
            $existingBank[] = $seedEntry;
            $knownIds[$seedId] = true;
            $changed = true;
        }
    }
    if ($existingBank !== $data['question_bank']) { $data['question_bank'] = $existingBank; $changed = true; }
    if (count($data['question_bank']) < 100) {
        foreach ($defaults['question_bank'] as $seedEntry) {
            if (count($data['question_bank']) >= 100 || count($data['question_bank']) >= 500) break;
            $seedId = (string)($seedEntry['id'] ?? '');
            if ($seedId !== '' && !isset($knownIds[$seedId])) { $data['question_bank'][] = $seedEntry; $knownIds[$seedId] = true; $changed = true; }
        }
    }
    if ($changed && !dailyQuestionAtomicWrite($path,$data)) error_log('Ryu Daily Question JSON migration could not be saved.');
    return $data;
}

function dailyQuestionNormalizeBank(array $rawBank): array {
    $bank = [];
    foreach (array_slice($rawBank,0,500) as $entry) {
        if (!is_array($entry)) continue;
        $type = (string)($entry['type'] ?? '');
        $question = trim((string)($entry['question'] ?? ''));
        if (!in_array($type,['poll','comment'],true) || $question === '' || mb_strlen($question,'UTF-8') > 500) continue;
        $id = (string)($entry['id'] ?? '');
        if (!preg_match('/\A[a-zA-Z0-9_-]{1,60}\z/',$id)) $id = 'question-'.(count($bank)+1);
        $normalized = ['id'=>$id,'type'=>$type,'question'=>$question];
        if ($type === 'poll') {
            $options = [];
            $rawOptions = $entry['options'] ?? [];
            if (!is_array($rawOptions)) continue;
            foreach (array_slice($rawOptions,0,4) as $option) {
                if (!is_string($option)) continue;
                $option = trim($option);
                if ($option === '' || mb_strlen($option,'UTF-8') > 100) continue;
                $key = mb_strtolower($option,'UTF-8');
                $seen = array_map(static fn($v)=>mb_strtolower($v,'UTF-8'),$options);
                if (!in_array($key,$seen,true)) $options[] = $option;
            }
            if (count($options) < 2) continue;
            $normalized['options'] = $options;
        }
        $bank[] = $normalized;
    }
    return $bank;
}

function dailyQuestionPublishIfDue(PDO $db, int $accountId): array {
    $path = RYU_ROOT.'/storage/daily-question.json';
    $lockPath = RYU_ROOT.'/storage/.daily-question.lock';
    $lock = @fopen($lockPath,'c+');
    if (!$lock) {
        error_log('Ryu Daily Question could not open its JSON lock.');
        return is_file($path) ? dailyQuestionReadStore($path) : dailyQuestionDefaultData();
    }
    @chmod($lockPath,0600);
    if (!@flock($lock,LOCK_EX)) {
        fclose($lock);
        error_log('Ryu Daily Question could not lock its JSON store.');
        return is_file($path) ? dailyQuestionReadStore($path) : dailyQuestionDefaultData();
    }
    try {
        $data = dailyQuestionReadStore($path);
        $timezoneName = (string)$data['timezone'];
        $timezone = new DateTimeZone($timezoneName);
        $now = new DateTimeImmutable('now',$timezone);
        [$hour,$minute] = array_map('intval',explode(':',(string)$data['publish_time']));
        $scheduled = $now->setTime($hour,$minute,0);
        $today = $now->format('Y-m-d');
        $data['timezone'] = $timezoneName;
        if ($now < $scheduled || $accountId < 1) return $data;

        $published = is_array($data['published'] ?? null) ? $data['published'] : [];
        $todayEntry = $published[$today] ?? null;
        if (is_array($todayEntry) && (int)($todayEntry['post_id'] ?? 0) > 0) {
            $verify = $db->prepare('SELECT id FROM posts WHERE id=? AND user_id=? LIMIT 1');
            $verify->execute([(int)$todayEntry['post_id'],$accountId]);
            if ($verify->fetchColumn()) return $data;
            unset($published[$today]);
        }

        $bank = dailyQuestionNormalizeBank($data['question_bank']);
        if (!$bank) {
            error_log('Ryu Daily Question has no valid entries in question_bank.');
            return $data;
        }
        $index = max(0,(int)$data['next_index']) % count($bank);
        $entry = $bank[$index];
        $startUtc = (new DateTimeImmutable($today.' 00:00:00',$timezone))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $endUtc = (new DateTimeImmutable($today.' 00:00:00',$timezone))->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        
        $recovery = $db->prepare('SELECT id FROM posts WHERE user_id=? AND body=? AND created_at>=? AND created_at<? ORDER BY id DESC LIMIT 1');
        $recovery->execute([$accountId,$entry['question'],$startUtc,$endUtc]);
        $postId = (int)$recovery->fetchColumn();
        if ($postId < 1) {
            $scheduledUtc = $scheduled->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            $db->beginTransaction();
            try {
                $db->prepare('INSERT INTO posts(user_id,body,created_at) VALUES(?,?,?)')->execute([$accountId,$entry['question'],$scheduledUtc]);
                $postId = (int)$db->lastInsertId();
                if ($entry['type'] === 'poll') {
                    $db->prepare('INSERT INTO polls(post_id) VALUES(?)')->execute([$postId]);
                    $pollId = (int)$db->lastInsertId();
                    $optionInsert = $db->prepare('INSERT INTO poll_options(poll_id,label,position) VALUES(?,?,?)');
                    foreach ($entry['options'] as $optionIndex=>$optionLabel) $optionInsert->execute([$pollId,$optionLabel,$optionIndex+1]);
                }
                $db->commit();
            } catch (Throwable $publishError) {
                if ($db->inTransaction()) $db->rollBack();
                throw $publishError;
            }
        }
        $published[$today] = [
            'date'=>$today,
            'post_id'=>$postId,
            'question_id'=>$entry['id'],
            'type'=>$entry['type'],
            'question'=>$entry['question'],
            'options'=>$entry['options'] ?? [],
            'published_at'=>$scheduled->format(DateTimeInterface::ATOM)
        ];
        $data['published'] = $published;
        $data['next_index'] = ($index+1) % count($bank);
        if (!dailyQuestionAtomicWrite($path,$data)) error_log('Ryu Daily Question post published but JSON log could not be updated; it will be recovered on the next request.');
        return $data;
    } catch (Throwable $publishError) {
        error_log('Ryu Daily Question scheduler failed: '.$publishError->getMessage());
        return isset($data) && is_array($data) ? $data : dailyQuestionDefaultData();
    } finally {
        @flock($lock,LOCK_UN);
        @fclose($lock);
    }
}
