(() => {
  const root = document.documentElement;
  const body = document.body;

  const english = root.dataset.lang === 'en' || root.lang === 'en';
  const ryuTerm = english ? 'Ryux' : 'ریوکس';
  const dictionary = {
    'خانه':'Home','جست‌وجو':'Search','ورود':'Log in','ثبت‌نام':'Sign up','پاسخ':'Reply','کاور':'Cover','روشن':'Light','تاریک':'Dark','ذخیره':'Save','انتشار':'Publish','مدیریت':'Admin','ویرایش':'Edit','Ryustها':'Ryusts','تنظیمات':'Settings','پیام‌ها':'Messages','بیوگرافی':'Bio','رمز عبور':'Password','ساخت حساب':'Create account','پیش‌نمایش':'Preview','گفت‌وگوها':'Conversations','Ryust تازه':'New Ryust','تصویر جدید':'New image','ثبت‌نام کن':'Sign up','حساب خصوصی':'Private account','خوش برگشتی':'Welcome back','نام نمایشی':'Display name','ویرایش‌شده':'Edited','انتخاب فونت':'Choose font','حساب نداری؟':'New to Ryu?','دنبال‌شونده':'Following','دنبال‌کننده':'Follower','رفع مسدودیت':'Unblock','ساده و روشن':'Clean and bright','خروج از حساب':'Log out','رفتن به خانه':'Go to Home','شناسه کاربری':'Username','لایک دریافتی':'Likes received','وارد شده‌اید':'You are signed in','ورود به حساب':'Log in','به Ryu بپیوند':'Join Ryu','تصویر پروفایل':'Profile picture','دنبال‌شوندگان':'Following','دنبال‌کنندگان':'Followers','ذخیره تنظیمات':'Save settings','مدیریت سامانه':'Administration','نمایش پروفایل':'View profile','تنظیمات برنامه':'App settings','حداقل ۱۰ نویسه':'At least 10 characters','حساب پیدا نشد.':'Account not found.','دنبال‌شونده‌ها':'Following','قبلاً عضو شدی؟':'Already a member?','ویرایش پروفایل':'Edit profile','پیام‌های خصوصی':'Direct messages','به Ryu خوش آمدی':'Welcome to Ryu','تنظیمات پروفایل':'Profile settings','حریم خصوصی حساب':'Account privacy','رفتن به جست‌وجو':'Go to Search','نوشته پیدا نشد.':'Post not found.','پست‌های ذخیره‌شده':'Saved posts','نتیجه‌ای پیدا نشد.':'No results found.','هنوز نوشته‌ای نیست':'No posts yet','گفت‌وگو را شروع کن':'Start a conversation','اولین Ryust را بنویس':'Write the first Ryust','هنوز گفت‌وگویی نداری':'No conversations yet','یک گفت‌وگو انتخاب کن':'Choose a conversation','بازگشت به پیام‌ها':'Back to messages','درخواست‌های حساب خصوصی':'Requests for private accounts','درخواست‌های دنبال‌کردن':'Follow requests','درخواست تازه‌ای نداری.':'No new requests.','حساب خصوصی شد.':'Your account is now private.','حساب عمومی شد و درخواست‌های قبلی پذیرفته شدند.':'Your account is public. Pending requests were accepted.','در حالت خصوصی، نوشته‌ها فقط برای دنبال‌کنندگان تأییدشده نمایش داده می‌شوند.':'With a private account, only approved followers can see your posts.','درخواست‌های دنبال‌کردن باید تأیید شوند.':'Follow requests must be approved.','ساده و روشن':'Clean and bright','مناسب محیط کم‌نور':'For low-light environments','پوسته و رنگ‌بندی':'Theme and colors','فونت رابط کاربری':'Interface font','پیش‌فرض دستگاه':'System default','نمونه متن فارسی Ryu':'Ryu font preview','فونت انتخاب‌شده ذخیره شد.':'Selected font saved.','ذخیره فونت انجام نشد. دوباره تلاش کن.':'Could not save the font. Please try again.','ذخیره حریم خصوصی':'Save privacy settings','تنظیمات پروفایل':'Profile settings','نام نمایشی، تصویر، کاور و توضیحات حساب از این بخش جدا مدیریت می‌شوند.':'Your name, photo, cover and bio are managed separately here.','تغییر فونت و پوسته، اطلاعات عمومی پروفایل تو را تغییر نمی‌دهد.':'Changing the font or theme does not change your public profile.','یک فضای دلنشین برای نوشتن':'A calm space to write','این نمونه، ظاهر فونت و پوسته انتخابی را نشان می‌دهد.':'This preview shows your selected font and theme.','برای نوشتن وارد شو':'Log in to write','ایده‌هایت را به اشتراک بگذار':'Share your ideas','چه چیزی در ذهنت می‌گذرد؟':'What’s on your mind?','نوشتن':'Write','همه':'For you','دنبال‌شونده‌ها':'Following','پاسخ‌ها':'Replies','دیدگاه':'Reply','دیدگاه‌ها':'Replies','هنوز پاسخی نوشته نشده است.':'No replies yet.','پاسخت را بنویس…':'Write a reply…','در پاسخ به @':'Replying to @','برای نوشتن پاسخ وارد حساب شو':'Log in to reply','هنوز بیویی نوشته نشده است.':'No bio yet.','این حساب خصوصی است':'This account is private','این پروفایل در دسترس نیست':'This profile is unavailable','امکان مشاهده این حساب وجود ندارد.':'You cannot view this account.','نوشته‌ها فقط برای دنبال‌کنندگان تأییدشده نمایش داده می‌شوند.':'Posts are visible only to approved followers.','ورود برای درخواست دنبال‌کردن':'Log in to request to follow','دنبال کردن':'Follow','لغو دنبال‌کردن':'Unfollow','درخواست دنبال‌کردن':'Request to follow','لغو درخواست':'Cancel request','درخواست دنبال‌کردن ارسال شد.':'Follow request sent.','دنبال‌کردن انجام شد.':'You are now following this account.','دنبال‌کردن لغو شد.':'You unfollowed this account.','درخواست لغو شد.':'Request cancelled.','اشتراک‌گذاری':'Share','اشتراک':'Share','پیام':'Message','مسدود کردن':'Block','مسدود کردن متقابل':'Block back','این حساب مسدود شود؟':'Block this account?','این حساب مسدود شد.':'Account blocked.','مسدودیت برداشته شد.':'Block removed.','پذیرفتن':'Accept','رد':'Decline','درخواست دنبال‌کردن پذیرفته شد.':'Follow request accepted.','درخواست رد شد.':'Request declined.','صفحه‌های فهرست':'List pages','قبلی':'Previous','بعدی':'Next','ویرایش Ryust':'Edit Ryust','حذف':'Delete','این Ryust حذف شود؟':'Delete this Ryust?','این پاسخ حذف شود؟':'Delete this reply?','دیدگاه خالی است.':'Reply cannot be empty.','دیدگاه ثبت شد.':'Reply posted.','دیدگاه‌ها زیاد است.':'Too many replies.','لایک دریافتی':'Likes received','لایک‌ها زیاد است.':'Too many likes.','پسندیدن':'Like','پسندیده‌شده':'Liked','ذخیره Ryust':'Save Ryust','حذف از ذخیره‌شده‌ها':'Remove from saved','برای ذخیره وارد شوید':'Log in to save','برای پسندیدن وارد شوید':'Log in to like','اشتراک‌گذاری Ryust':'Share Ryust','پیوند Ryust کپی شد.':'Ryust link copied.','پیوند پروفایل کپی شد.':'Profile link copied.','امکان کپی پیوند وجود ندارد.':'Could not copy the link.','اشتراک‌گذاری انجام نشد.':'Sharing failed.','پست‌های ذخیره‌شده':'Saved posts','هنوز Ryusti ذخیره نکرده‌ای':'You have no saved Ryusts yet.','بازدیدها':'Views','بازدید':'view','ذخیره‌شده‌ها':'Saved','جست‌وجوی نوشته یا کاربر':'Search posts or users','جست‌وجو':'Search','عبارتی بنویس تا جست‌وجو شود.':'Enter a search term.','پیامت را بنویس…':'Write a message…','ارسال پیام':'Send message','شما:':'You:','این کاربر در دسترس نیست':'This user is unavailable','این گفت‌وگو مسدود است؛ پیام تازه نمی‌توانی بفرستی.':'This conversation is blocked. You cannot send new messages.','از فهرست کناری یکی از گفتگوها را باز کن یا از پروفایل کاربران پیام تازه‌ای بفرست.':'Choose a conversation or start one from a user profile.','برای شروع یک گفت‌وگو، کاربری را انتخاب کن.':'Choose a person to start a conversation.','این ارتباط به‌دلیل مسدودسازی امکان‌پذیر نیست.':'This action is unavailable because of blocking.','زبان برنامه':'Language','فارسی':'Persian','انگلیسی':'English','ذخیره تنظیمات':'Save settings','فونت انتخاب‌شده معتبر نیست.':'Invalid font selection.','پوسته انتخاب‌شده معتبر نیست.':'Invalid theme selection.','زبان انتخاب‌شده معتبر نیست.':'Invalid language selection.','تنظیمات ظاهری ذخیره شد.':'Appearance settings saved.','وارد حساب Ryu شو':'Log in to your Ryu account','ورود':'Log in','رمز عبور':'Password','نام نمایشی الزامی است.':'Display name is required.','تصویر جدید':'New image','JPG / PNG / WebP · حداکثر ۳ مگ':'JPG / PNG / WebP · up to 3 MB','پشتیبانی: **بولد**، *ایتالیک*، ~~خط‌خورده~~، # تیتر، فهرست و [لینک](https://example.com)':'Supports **bold**, *italic*, ~~strikethrough~~, # headings, lists and [links](https://example.com)','این نوشته در دسترس نیست.':'This post is unavailable.','Ryust تازه':'New Ryust','منتشر شد.':'Published.','خوش آمدید.':'Welcome.','خوش برگشتید.':'Welcome back.','خارج شدید.':'You have logged out.','خطایی رخ داد.':'Something went wrong.','لطفاً وارد شوید.':'Please log in.','متن خالی است.':'Text cannot be empty.','پست پیدا نشد.':'Post not found.','کاربر پیدا نشد.':'User not found.','شناسه یا رمز عبور اشتباه است.':'Incorrect username or password.','دسترسی این حساب توسط مدیریت مسدود شده است.':'This account has been suspended by an administrator.','حساب مدیر ساخته شد.':'Administrator account created.','درخواست نامعتبر.':'Invalid request.','حساب کاربر مسدود شد.':'User account blocked.','حساب کاربر حذف شد.':'User account deleted.','حساب عمومی است؛ دنبال‌کردن انجام شد.':'This account is public; you are now following it.','اجازه حذف ندارید.':'You are not allowed to delete this.','اجازه ویرایش ندارید.':'You are not allowed to edit this.','اجازه دیدن یا پاسخ به این پست را ندارید.':'You cannot view or reply to this post.','اجازه دسترسی ندارید.':'Access denied.','حساب مدیر قابل مسدودسازی نیست.':'Administrator accounts cannot be blocked.','این حساب مسدود شده است.':'This account is blocked.','تصویر پروفایل حذف شد.':'Profile picture removed.','کاور پروفایل حذف شد.':'Profile cover removed.','تمام Ryustهای کاربر حذف شدند.':'All Ryusts by this user were deleted.','پروفایل به‌روز شد.':'Profile updated.','بازگشت به گفت‌وگوها':'Back to conversations','حساب خصوصی':'Private account','نام نمایشی':'Display name','تصویر پروفایل':'Profile picture','بیوگرافی':'Bio','کاور':'Cover','ذخیره':'Save','اشتراک‌گذاری':'Share','تنظیمات':'Settings','خروج از حساب':'Log out','پروفایل':'Profile','خانه':'Home','مدیریت سامانه':'Admin panel'
  };
  Object.assign(dictionary, {
    'این نظرسنجی آزمون است و یک پاسخ درست دارد':'This is a quiz with one correct answer',
    'پاسخ درست':'Correct answer','انتخاب گزینهٔ درست':'Choose the correct option','هر کاربر پس از انتخاب پاسخ، نتیجه را می‌بیند.':'Each user sees the result after answering.',
    'آزمون · پاسخ درست پس از انتخاب نمایش داده می‌شود':'Quiz · the correct answer appears after you vote',
    'آفرین! پاسخ درست بود.':'Correct answer! Well done.','این پاسخ درست نبود.':'That answer was incorrect.','پاسخ درست مشخص شده است.':'The correct answer is marked.',
    'پاسخت درست بود.':'Your answer was correct.','پاسخت نادرست بود؛ پاسخ درست مشخص شده است.':'Your answer was incorrect; the correct answer is marked.',
    'پسندیدن دیدگاه':'Like comment','لغو پسندیدن':'Unlike'
  });

  Object.assign(dictionary, {
    'تأیید هویت مدیر':'Administrator verification','برای دسترسی به ابزارهای حساس مدیریت، رمز عبور حساب مدیر را دوباره وارد کن. این تأیید پس از ۱۵ دقیقه منقضی می‌شود.':'Re-enter the administrator password to access sensitive controls. This verification expires after 15 minutes.',
    'رمز عبور مدیر':'Administrator password','تأیید و ورود به مدیریت':'Verify and open admin panel','دسترسی مدیریتی برای ۱۵ دقیقه تأیید شد.':'Administrator access verified for 15 minutes.',
    'رمز عبور مدیر اشتباه است.':'Incorrect administrator password.','تلاش‌های تأیید مدیر زیاد است؛ ۱۵ دقیقه بعد دوباره تلاش کن.':'Too many verification attempts. Try again in 15 minutes.',
    'ویرایش شناسه کاربری':'Edit username','ذخیره شناسه':'Save username','فقط مدیر می‌تواند شناسهٔ ۲ تا ۲۴ نویسه‌ای تنظیم کند.':'Only an administrator can set a 2–24 character username.',
    'شناسهٔ جدید باید ۲ تا ۲۴ نویسه انگلیسی، عدد یا زیرخط باشد.':'The new username must contain 2–24 English letters, numbers or underscores.','این شناسه قبلاً استفاده شده است.':'This username is already in use.','شناسهٔ کاربر به‌روزرسانی شد.':'Username updated.',
    'مدیریت Ryu':'Ryu administration','حساب‌های کاربری':'User accounts','حساب':'Account','حساب مسدود':'Suspended accounts',
    'جست‌وجوی نام یا شناسه':'Search by name or username','پاک‌کردن':'Clear','حسابی پیدا نشد.':'No accounts found.',
    'مدیریت حساب':'Manage account','برداشتن تیک':'Remove verification','تیک آبی':'Blue verification',
    'رفع مسدودی':'Unban account','بن کاربر':'Ban user','حذف پروفایل':'Remove avatar','حذف کاور':'Remove cover',
    'حذف همه Ryustها':'Delete all Ryusts','حذف حساب':'Delete account','مسدود':'Suspended','مدیر':'Administrator',
    'صفحه‌های کاربران':'User pages','صفحه':'Page','قبلی':'Previous','بعدی':'Next','از':'of',
    'تیک آبی فعال شد.':'Verification enabled.','تیک آبی برداشته شد.':'Verification removed.',
    'مسدودیت حساب برداشته شد.':'Account suspension removed.','حساب و محتوای این کاربر برای همیشه حذف شود؟':'Permanently delete this account and its content?',
    'تصویر پروفایل این کاربر حذف شود؟':'Remove this user’s profile picture?','کاور این کاربر حذف شود؟':'Remove this user’s cover?',
    'تمام Ryustهای این کاربر حذف شوند؟':'Delete all Ryusts by this user?','این حساب مسدود شود؟':'Suspend this account?',
    'نام یا شناسه':'Name or username','حساب‌های خصوصی':'Private accounts','ذخیره‌ها':'Bookmarks',
    'نوشتن Ryust':'Write a Ryust','باز کردن منوی حساب':'Open account menu','بستن منو':'Close menu',
    'برای دسترسی به امکانات وارد شو':'Log in to access features','ویرایش':'Edit','حذف':'Delete',
    'حساب پیدا نشد.':'Account not found.','پروفایل':'Profile','خانه':'Home','جست‌وجو':'Search',
    'پیام‌های خصوصی':'Direct messages','پست‌های ذخیره‌شده':'Saved posts','تنظیمات برنامه':'App settings',
    'مدیریت سامانه':'Admin panel','خروج از حساب':'Log out','نمایش پروفایل':'View profile','عضو از':'Joined on',
    'Ryust تازه':'New Ryust','چه چیزی در ذهنت می‌گذرد؟':'What’s on your mind?',
    'حساب خصوصی':'Private account','دنبال‌کنندگان':'Followers','دنبال‌شوندگان':'Following',
    'درخواست‌های دنبال‌کردن':'Follow requests','ذخیره تنظیمات':'Save settings','زبان برنامه':'Language',
    'اعلان‌ها':'Notifications','گفت‌وگو':'Conversation','دیدگاه‌ها و گفتگوهای این Ryust':'Comments and replies on this Ryust',
    'اتفاق‌های تازه در Ryu':'Recent activity on Ryu','فعلاً اعلانی نداری':'You have no notifications yet',
    'برای نوشتن دیدگاه وارد حساب شو':'Log in to write a comment','پاسخ':'Reply','دیدگاهت را بنویس…':'Write a comment…',
    'روی Ryust تو دیدگاه گذاشت.':'commented on your Ryust.','به دیدگاهت پاسخ داد.':'replied to your comment.',
    'دنبالت کرد.':'followed you.','درخواست دنبال‌کردنت را فرستاد.':'sent you a follow request.','درخواست دنبال‌کردنت پذیرفته شد.':'accepted your follow request.','Ryust تو را پسندید.':'liked your Ryust.','در یک Ryust یا دیدگاه منشن‌ات کرد.':'mentioned you in a Ryust or comment.',
    'یک Ryust تازه منتشر کرد.':'published a new Ryust.','لایک‌ها، دیدگاه‌ها، پاسخ‌ها، دنبال‌کنندگان و منشن‌ها اینجا نمایش داده می‌شوند.':'Likes, comments, replies, followers and mentions appear here.',
    'دیدگاه‌ها و گفتگوهای این Ryust':'Comments and replies on this Ryust','دیدگاه خالی است.':'Comment cannot be empty.',
    'دیدگاه ثبت شد.':'Comment posted.','پاسخت ثبت شد.':'Your reply was posted.','این دیدگاه حذف شود؟':'Delete this comment?',
    'در پاسخ به @':'Replying to @','گفت‌وگو دربارهٔ این Ryust':'Discuss this Ryust'
  });

  Object.assign(dictionary, {
    'پیش‌نویس‌ها':'Drafts','پیش‌نویس':'Draft','هنوز پیش‌نویسی نداری':'No drafts yet',
    'نوشته‌هایت خودکار ذخیره می‌شوند و بعداً می‌توانی ادامه‌شان بدهی.':'Your writing is saved automatically so you can continue later.',
    'یک Ryux بنویس؛ حتی اگر منتشرش نکنی، اینجا نگه داشته می‌شود.':'Start a Ryux. Even if you do not publish it, it will be kept here.',
    'ادامه نوشتن':'Continue writing','ذخیرهٔ خودکار فعال است':'Auto-save is on',
    'در حال ذخیره پیش‌نویس…':'Saving draft…','پیش‌نویس ذخیره شد':'Draft saved',
    'ذخیرهٔ پیش‌نویس انجام نشد':'Draft could not be saved','این پیش‌نویس حذف شود؟':'Delete this draft?',
    'پیش‌نویس حذف شد.':'Draft deleted.','نوشتن Ryux':'Write a Ryux'
  });

  Object.assign(dictionary, {
    'نوع انتشار':'Post type','Ryux معمولی':'Standard Ryux','نظرسنجی':'Poll','زنجیرهٔ Ryux':'Ryux series',
    'گزینه‌های نظرسنجی':'Poll options','گزینهٔ اول':'First option','گزینهٔ دوم':'Second option','گزینهٔ سوم (اختیاری)':'Third option (optional)','گزینهٔ چهارم (اختیاری)':'Fourth option (optional)',
    'عنوان زنجیره':'Series title','بخش دوم':'Part two','بخش سوم (اختیاری)':'Part three (optional)','بخش چهارم (اختیاری)':'Part four (optional)','بخش پنجم (اختیاری)':'Part five (optional)','بخش ششم (اختیاری)':'Part six (optional)',
    'نظرسنجی منتشر شد.':'Poll published.','زنجیرهٔ Ryux منتشر شد.':'Ryux series published.','برای نظرسنجی دست‌کم دو گزینهٔ متفاوت وارد کن.':'Enter at least two different poll options.',
    'مدت وضعیت باید بین ۱۰ دقیقه تا ۲۴ ساعت باشد.':'Status duration must be between 10 minutes and 24 hours.','وضعیت حذف شد.':'Status removed.','وضعیت موقت':'Temporary status','وضعیت برای ':'Status set for ',
    'وضعیت موقت':'Temporary status','ذخیره وضعیت':'Save status','متن وضعیت':'Status text','مدت نمایش (دقیقه)':'Display duration (minutes)','شخصی‌سازی پروفایل':'Customize profile','رنگ تأکیدی پروفایل':'Profile accent color','چیدمان پروفایل':'Profile layout','استاندارد':'Classic','فشرده':'Compact','ذخیره ظاهر پروفایل':'Save profile appearance','ظاهر پروفایل ذخیره شد.':'Profile appearance saved.',
    'حساب‌های متصل':'Linked accounts','حداکثر دو حساب می‌توانند در این نشست مرورگر متصل باشند. برای افزودن یا جابه‌جایی، رمز حساب مقصد دوباره بررسی می‌شود؛ رمزها ذخیره نمی‌شوند.':'Up to two accounts can be linked in this browser session. The destination password is checked before linking or switching; passwords are never stored.',
    'حساب دوم با موفقیت متصل شد.':'Second account linked.','حداکثر دو حساب می‌توانی متصل کنی.':'You can link up to two accounts.','افزودن حساب دوم':'Add a second account','شناسه حساب دوم':'Second account username','رمز عبور حساب دوم':'Second account password','اتصال حساب':'Link account','حساب فعلی':'Current account','رمز حساب':'Account password','تغییر حساب':'Switch account','جدا کردن':'Unlink','حساب تغییر کرد.':'Account switched.','حساب دوم از این دستگاه جدا شد.':'Second account unlinked from this device.','تاریخچهٔ فعالیت':'Activity history','فعالیت‌های اخیر حساب خودت را اینجا می‌بینی؛ این فهرست برای دیگران قابل مشاهده نیست.':'Your recent account activity is shown here. Only you can see this list.','هنوز فعالیتی ثبت نشده است.':'No activity recorded yet.','یک Ryux منتشر کردی':'You published a Ryux','یک Ryux را پسندیدی':'You liked a Ryux','برای یک Ryux دیدگاه گذاشتی':'You commented on a Ryux','به یک دیدگاه پاسخ دادی':'You replied to a comment','یک Ryux را ذخیره کردی':'You saved a Ryux','در یک نظرسنجی رأی دادی':'You voted in a poll','یک حساب را دنبال کردی':'You followed an account','زنجیرهٔ چندبخشی':'Multi-part series','رأی تو ثبت شد.':'Your vote was recorded.','قبلاً در این نظرسنجی رأی داده‌ای.':'You have already voted in this poll.','رأی':'votes','برای رأی دادن وارد شو':'Log in to vote'
  });

  Object.assign(dictionary, {
    'حداکثر دو حساب می‌توانند به یکدیگر متصل باشند. برای اتصال، جابه‌جایی و جداسازی، رمز حساب مربوط دوباره بررسی می‌شود؛ هیچ رمزی ذخیره نمی‌شود.':'A maximum of two accounts can be linked together. Passwords are re-checked when linking, switching or unlinking; no password is stored.',
    'رمز حساب فعلی':'Current account password','رمز حساب مقصد':'Destination account password','رمز حساب فعلی برای جداسازی':'Current account password to unlink',
    'برای جداکردن حساب، رمز حساب فعلی را درست وارد کن.':'Enter the correct current account password to unlink this account.',
    'تعداد تلاش‌های جداسازی حساب زیاد است.':'Too many unlink attempts. Try again later.',
    'اطلاعات هر دو حساب را کامل وارد کن.':'Enter the credentials for both accounts.',
    'رمز حساب فعلی درست نیست.':'The current account password is incorrect.',
    'این حساب قبلاً به حساب دیگری متصل شده است؛ ابتدا آن را جدا کن.':'This account is already linked. Unlink it first.',
    'یکی از حساب‌ها قبلاً به حساب دیگری متصل شده است.':'One of these accounts is already linked to another account.',
    'حساب انتخاب‌شده به این حساب متصل نیست.':'The selected account is not linked to this account.',
    'حساب دوم جدا شد.':'The second account was unlinked.',
    'گزینه‌های پروفایل':'Profile options','مسدود کردن':'Block account','مسدود کردن متقابل':'Block back','رفع مسدودیت':'Unblock account',
    'مسدودیت این حساب برداشته شود؟':'Unblock this account?','حساب متصل از این جفت جدا شود؟':'Unlink this account pair?'
  });

  Object.assign(dictionary, {
    'سؤال روز':'Daily question','هر روز یک موضوع تازه برای گفت‌وگو':'A fresh topic to discuss every day',
    'ساعت':'At','به وقت ایران':'Iran time','سؤال امروز در راه است':'Today’s question is coming',
    'سؤال روز در ساعت تعیین‌شده منتشر می‌شود.':'The daily question is published at the scheduled time.',
    'نظرسنجی':'Poll',
    'برای یک روز آزاد و بی‌برنامه کدام را انتخاب می‌کنی؟':'What would you choose for a free day with no plans?',
    'قدم‌زدن در طبیعت':'A walk in nature','خواندن یک کتاب':'Reading a book','تماشای فیلم یا انیمه':'Watching a movie or anime','یادگیری یا ساختن چیزی':'Learning or making something',
    'چه چیزی باعث می‌شود یک داستان را تا مدت‌ها به خاطر بسپاری؟':'What makes you remember a story for a long time?',
    'برای آشنایی با آدم‌های جدید کدام فضا را ترجیح می‌دهی؟':'Which setting do you prefer for meeting new people?',
    'گفت‌وگوی متنی':'Text chat','جمع‌های کوچک':'Small gatherings','فعالیت مشترک':'Shared activities','فعلاً ترجیح می‌دهم تنها باشم':'I currently prefer being alone',
    'یک عادت کوچک که معمولاً روزت را بهتر می‌کند چیست؟':'What small habit usually makes your day better?',
    'بیشتر دوست داری در Ryu چه محتوایی ببینی؟':'What kind of content would you like to see more on Ryu?',
    'داستان و تجربه‌ها':'Stories and experiences','بحث و گفت‌وگو':'Discussions','هنر و طراحی':'Art and design','برنامه‌نویسی و فناوری':'Programming and technology',
    'آخرین موضوعی که درباره‌اش کنجکاو شدی چه بود؟':'What was the last topic you got curious about?',
    'در یک داستان یا بازی کدام عنصر بیشتر جذبت می‌کند؟':'Which element draws you most into a story or game?',
    'جهان‌سازی':'Worldbuilding','شخصیت‌پردازی':'Character development','معما و راز':'Mystery and secrets','انتخاب‌ها و پیامدها':'Choices and consequences',
    'اگر می‌توانستی چند ساعت در یک مکان آرام بگذرانی، آن مکان چه شکلی بود؟':'If you could spend a few hours somewhere quiet, what would that place be like?',
    'برای تجربه کردن یک داستان کدام قالب را بیشتر می‌پسندی؟':'Which format do you prefer for experiencing a story?',
    'کتاب':'Book','فیلم یا سریال':'Movie or series','بازی ویدیویی':'Video game','انیمیشن':'Animation',
    'چه مهارتی هست که مدت‌هاست دوست داری یاد بگیری؟':'What skill have you wanted to learn for a long time?',
    'معمولاً موسیقی را چه زمانی بیشتر گوش می‌کنی؟':'When do you usually listen to music the most?',
    'هنگام استراحت':'While relaxing','موقع انجام کارها':'While doing things','در مسیر رفت‌وآمد':'During a commute','تقریباً هر زمان':'Almost anytime',
    'به نظرت چه چیزی یک فضای آنلاین را به جامعه‌ای دوست‌داشتنی تبدیل می‌کند؟':'What do you think makes an online space a welcoming community?',
    'برای آخر هفته کدام برنامه جذاب‌تر است؟':'Which plan sounds most appealing for the weekend?',
    'طبیعت‌گردی':'A trip to nature','خانه و استراحت':'Staying home and resting','دیدار دوستان':'Meeting friends','ساختن یا یادگرفتن چیزی':'Making or learning something',
    'یک اثر، کتاب، بازی یا انیمه معرفی کن که فکر می‌کنی ارزش تجربه کردن دارد؛ چرا؟':'Recommend a work, book, game or anime you think is worth experiencing. Why?',
    'در بحث‌های آنلاین کدام را بیشتر می‌پسندی؟':'Which do you prefer in online discussions?',
    'پاسخ کوتاه و مستقیم':'Short, direct replies','بحث عمیق و مفصل':'Deep, detailed discussion','نظرسنجی و رأی‌گیری':'Polls and voting','خواندن دیدگاه‌های مختلف':'Reading different viewpoints',
    'اگر می‌توانستی از همهٔ کاربران Ryu فقط یک سؤال بپرسی، چه می‌پرسیدی؟':'If you could ask all Ryu users just one question, what would it be?',
    'رأی تو ثبت شده':'Your vote is recorded','برای رأی دادن وارد شو':'Log in to vote'
  });

  Object.assign(dictionary, {
    'یک پیام تازه برایت فرستاد.': 'sent you a new message.',
    'پاسخ به پیام': 'Reply to message',
    'نوع انتشار را انتخاب کن': 'Choose a post type',
    'یک نوشتهٔ ساده منتشر کن.': 'Publish a regular text post.',
    'از کاربران رأی بگیر.': 'Ask people to vote.',
    'نوشته را در چند بخش منتشر کن.': 'Publish a multi-part post.',
    'پیام تازه از ': 'New message from '
  });

  const localizeRyuTerm = (value) => {
    const patterns = /Ryustهای|Ryustها|Ryusts|Ryusti|Ryust/g;
    return value.replace(patterns, (match) => {
      if (english) return 'Ryux';
      if (match === 'Ryustهای') return 'ریوکس‌های';
      if (match === 'Ryustها' || match === 'Ryusts') return 'ریوکس‌ها';
      return 'ریوکس';
    });
  };
  const translateValue = (value) => {
    const trimmed = value.trim();
    let translated = english ? dictionary[trimmed] : undefined;
    if (english && !translated) {
      let m = trimmed.match(/^(\d+)\s+درخواست دنبال‌کردن$/u);
      if (m) translated = `${m[1]} follow requests`;
      m = trimmed.match(/^(\d+)\s+بازدید$/u);
      if (m) translated = `${m[1]} views`;
      m = trimmed.match(/^(\d+)\s+رأی(?:\s+·\s+برای رأی دادن وارد شو)?$/u);
      if (m) translated = `${m[1]} votes${trimmed.includes('·') ? ' · Log in to vote' : ''}`;
      m = trimmed.match(/^(\d+)\s+رأی\s+·\s+رأی تو ثبت شده$/u);
      if (m) translated = `${m[1]} votes · Your vote is recorded`;
    }
    const leading = value.match(/^\s*/)?.[0] || '';
    const trailing = value.match(/\s*$/)?.[0] || '';
    const result = translated ? leading + translated + trailing : value;
    return localizeRyuTerm(result);
  };
  Object.assign(dictionary, {
    'اعلان‌های Ryu': 'Ryu notifications',
    'برای باخبرشدن از پیام‌ها و اتفاق‌های تازه، اعلان مرورگر را فعال کن. هر زمان خواستی می‌توانی از تنظیمات خاموشش کنی.': 'Enable browser notifications to stay up to date with messages and activity. You can turn them off in settings at any time.',
    'فعال‌سازی اعلان‌ها': 'Enable notifications',
    'فعلاً نه': 'Not now',
    'اعلان‌های دستگاه': 'Device notifications',
    'تنظیم اعلان‌هایی که خارج از خود سایت نمایش داده می‌شوند.': 'Manage notifications shown outside the website.',
    'خاموش‌کردن این گزینه فقط اعلان‌های مرورگر را متوقف می‌کند؛ اعلان‌های داخل Ryu همچنان در صفحهٔ اعلان‌ها ثبت و نمایش داده می‌شوند.': 'Turning this off only stops browser push notifications. In-site notifications will still appear in Ryu.',
    'ارسال اعلان‌های دستگاه فعال باشد': 'Enable device notifications',
    'پیام‌ها، دنبال‌کردن‌ها و تعامل‌های تازه را به‌صورت Push دریافت کن.': 'Receive push notifications for messages, follows and new activity.',
    'ذخیره تنظیم اعلان': 'Save notification setting',
    'فعال‌سازی مجوز مرورگر': 'Enable browser permission',
    'وضعیت مجوز مرورگر پس از بررسی نمایش داده می‌شود.': 'Browser permission status will appear here.',
    'روشن‌کردن اعلان‌های دستگاه': 'Enable notifications from this account',
    'خاموش‌کردن اعلان‌های دستگاه': 'Mute notifications from this account',
    'ارسال اعلان‌های دستگاه خاموش شد؛ اعلان‌های داخل سایت همچنان نمایش داده می‌شوند.': 'Browser push is off; in-site notifications will continue to appear.',
    'ارسال اعلان‌های دستگاه فعال شد؛ اعلان‌های داخل سایت همواره حفظ می‌شوند.': 'Browser push is enabled; in-site notifications remain available.',
    'اعلان‌های دستگاه از این حساب خاموش شدند؛ اعلان‌های داخل سایت تغییر نمی‌کنند.': 'Push notifications from this account are muted. In-site notifications are unchanged.',
    'اعلان‌های دستگاه از این حساب دوباره فعال شدند.': 'Push notifications from this account are enabled again.',
    'برای دریافت اعلان‌ها، ابتدا مجوز مرورگر را فعال کن.': 'Enable browser permission to receive notifications.',
    'مجوز اعلان در مرورگر رد شده است؛ آن را از تنظیمات سایت در مرورگر فعال کن.': 'Notification permission was denied. Enable it in your browser site settings.',
    'این دستگاه برای دریافت اعلان آماده شد.': 'This device is ready to receive notifications.',
    'مجوز اعلان فعال است.': 'Notification permission is granted.',
    'مجوز اعلان فعال است؛ ارسال Push در تنظیمات Ryu خاموش است.': 'Permission is granted, but push delivery is disabled in Ryu settings.',
    'درخواست مجوز اعلان انجام نشد.': 'Could not request notification permission.'
  });

  const walker = document.createTreeWalker(body, NodeFilter.SHOW_TEXT);
  const translationSkip = 'script,style,textarea,input,code,pre,.markdown,.bubble,.post-body,.profile-bio,.comment-body,.post-author,.post-handle,.comment-author-name,.comment-handle,.connections-handle,.profile-identity,.person-row-copy,.account-menu-head,.user-mini,.conversation-person,.notification-actor,.admin-user-name,.admin-user-identity > small';
  while (walker.nextNode()) {
    const node = walker.currentNode;
    const parent = node.parentElement;
    const value = node.nodeValue || '';
    if (!value.trim() || !parent || parent.closest(translationSkip)) continue;
    node.nodeValue = translateValue(value);
  }
  document.querySelectorAll('[placeholder],[title],[aria-label],[data-confirm]').forEach((el) => {
    ['placeholder','title','aria-label','data-confirm'].forEach((attr) => {
      if (el.hasAttribute(attr)) el.setAttribute(attr, translateValue(el.getAttribute(attr) || ''));
    });
  });
  document.title = translateValue(document.title);

  const notify = (message) => {
    let toast = document.getElementById('ryu-share-toast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'ryu-share-toast';
      toast.className = 'ryu-toast';
      toast.setAttribute('role', 'status');
      toast.setAttribute('aria-live', 'polite');
      document.body.appendChild(toast);
    }
    toast.textContent = translateValue(message);
    toast.classList.add('visible');
    window.clearTimeout(notify.timer);
    notify.timer = window.setTimeout(() => toast.classList.remove('visible'), 2300);
  };

  const menuTrigger = document.querySelector('[data-menu-trigger]');
  const accountMenu = document.getElementById('account-menu');
  const menuScrim = document.querySelector('[data-menu-close]');
  const setMenuOpen = (open) => {
    if (!menuTrigger || !accountMenu) return;
    accountMenu.hidden = !open;
    menuTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    body.classList.toggle('account-menu-open', open);
    if (open) {
      const firstLink = accountMenu.querySelector('a, button[type=submit]');
      window.setTimeout(() => firstLink?.focus({ preventScroll: true }), 40);
    } else {
      menuTrigger.focus({ preventScroll: true });
    }
  };
  menuTrigger?.addEventListener('click', () => {
    setMenuOpen(menuTrigger.getAttribute('aria-expanded') !== 'true');
  });
  menuScrim?.addEventListener('click', () => setMenuOpen(false));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menuTrigger?.getAttribute('aria-expanded') === 'true') setMenuOpen(false);
  });
  accountMenu?.querySelectorAll('a, button[type="submit"]').forEach((item) => {
    item.addEventListener('click', () => setMenuOpen(false));
  });

  const settingsForm = document.querySelector('.settings-form');
  const fontInput = settingsForm?.querySelector('input[name="font"]');
  const fontDialog = document.getElementById('font-dialog');
  const fontBackdrop = document.getElementById('font-dialog-backdrop');
  const fontTrigger = document.querySelector('[data-font-open]');
  const fontLabel = document.getElementById('font-choice-label');
  const fontLabels = { system: 'پیش‌فرض دستگاه', iransans: 'IRANSans', tanha: 'Tanha', vazirmatn: 'Vazirmatn' };
  const closeFontDialog = () => {
    if (!fontDialog || !fontBackdrop || (fontDialog.hidden && fontBackdrop.hidden)) return;
    fontDialog.hidden = true;
    fontBackdrop.hidden = true;
    body.classList.remove('font-dialog-open');
    fontTrigger?.focus();
  };
  const openFontDialog = () => {
    if (!fontDialog || !fontBackdrop) return;
    fontBackdrop.hidden = false;
    fontDialog.hidden = false;
    body.classList.add('font-dialog-open');
    fontDialog.querySelector('[data-font-value][aria-pressed="true"]')?.focus();
  };
  fontTrigger?.addEventListener('click', openFontDialog);
  document.querySelectorAll('[data-font-close]').forEach((button) => button.addEventListener('click', closeFontDialog));
  fontBackdrop?.addEventListener('click', closeFontDialog);
  document.querySelectorAll('[data-font-value]').forEach((button) => {
    button.addEventListener('click', async () => {
      if (!fontInput || button.disabled) return;
      const value = button.dataset.fontValue || 'system';
      const oldValue = fontInput.value || 'system';
      if (value === oldValue) { closeFontDialog(); return; }
      const familyByValue = { iransans: 'IRANSans', tanha: 'Tanha', vazirmatn: 'Vazirmatn' };
      const options = Array.from(document.querySelectorAll('[data-font-value]'));
      options.forEach((option) => { option.disabled = true; });
      try {
        if (value !== 'system' && document.fonts?.load) {
          const loadedFaces = await document.fonts.load('16px "' + familyByValue[value] + '"');
          if (!loadedFaces.length) throw new Error('Selected local font could not be loaded.');
        }
        const csrfInput = settingsForm?.querySelector('input[name="_csrf"]');
        if (!csrfInput?.value) throw new Error('Missing security token.');
        const payload = new FormData();
        payload.append('_csrf', csrfInput.value);
        payload.append('action', 'save_font_preference');
        payload.append('font', value);
        const response = await fetch('index.php', {
          method: 'POST',
          body: payload,
          credentials: 'same-origin',
          headers: { 'X-Ryu-Ajax': '1', 'Accept': 'application/json' }
        });
        const result = await response.json();
        if (!response.ok || !result || result.ok !== true || result.font !== value) {
          throw new Error((result && result.message) || 'Font preference could not be saved.');
        }
        fontInput.value = value;
        root.dataset.font = value;
        options.forEach((option) => {
          const selected = option.dataset.fontValue === value;
          option.classList.toggle('selected', selected);
          option.setAttribute('aria-pressed', selected ? 'true' : 'false');
          option.querySelector('.font-choice-check')?.remove();
          if (selected) {
            const mark = document.createElement('span');
            mark.className = 'font-choice-check';
            mark.textContent = '✓';
            option.appendChild(mark);
          }
        });
        if (fontLabel) fontLabel.textContent = fontLabels[value] || fontLabels.system;
        closeFontDialog();
        notify('فونت انتخاب‌شده ذخیره شد.');
      } catch (error) {
        notify('ذخیره فونت انجام نشد. دوباره تلاش کن.');
      } finally {
        options.forEach((option) => { option.disabled = false; });
      }
    });
  });
  if (settingsForm) {
    const themeInputs = settingsForm.querySelectorAll('input[name="theme"]');
    const applyPreview = () => {
      const checkedTheme = settingsForm.querySelector('input[name="theme"]:checked');
      if (checkedTheme) root.dataset.theme = checkedTheme.value;
      if (fontInput) root.dataset.font = fontInput.value;
      const themeMeta = document.querySelector('meta[name="theme-color"]');
      if (themeMeta) themeMeta.setAttribute('content', root.dataset.theme === 'dark' ? '#11121b' : '#f6f7fb');
    };
    themeInputs.forEach((input) => input.addEventListener('change', applyPreview));
    applyPreview();
  }

  if (document.querySelector('.messages-shell.has-thread')) {
    body.classList.add('message-thread-open');
  }

  let confirmDialog = null;
  let confirmBackdrop = null;
  let confirmAction = null;
  const closeConfirm = (accepted) => {
    if (!confirmDialog) return;
    confirmDialog.hidden = true;
    confirmBackdrop.hidden = true;
    body.classList.remove('confirm-dialog-open');
    const callback = confirmAction;
    confirmAction = null;
    if (accepted && typeof callback === 'function') callback();
  };
  const openConfirm = (message, callback) => {
    if (!confirmDialog) {
      confirmBackdrop = document.createElement('button');
      confirmBackdrop.type = 'button';
      confirmBackdrop.className = 'ryu-confirm-backdrop';
      confirmBackdrop.setAttribute('aria-label', english ? 'Close dialog' : 'بستن');
      confirmDialog = document.createElement('section');
      confirmDialog.className = 'ryu-confirm-dialog';
      confirmDialog.setAttribute('role', 'dialog');
      confirmDialog.setAttribute('aria-modal', 'true');
      confirmDialog.setAttribute('aria-labelledby', 'ryu-confirm-title');
      confirmDialog.innerHTML = '<div class="ryu-confirm-icon">!</div><h2 id="ryu-confirm-title"></h2><p class="ryu-confirm-message"></p><div class="ryu-confirm-actions"><button type="button" class="ryu-confirm-cancel"></button><button type="button" class="ryu-confirm-accept"></button></div>';
      body.append(confirmBackdrop, confirmDialog);
      confirmBackdrop.addEventListener('click', () => closeConfirm(false));
      confirmDialog.querySelector('.ryu-confirm-cancel').addEventListener('click', () => closeConfirm(false));
      confirmDialog.querySelector('.ryu-confirm-accept').addEventListener('click', () => closeConfirm(true));
    }
    confirmDialog.querySelector('#ryu-confirm-title').textContent = english ? 'Please confirm' : 'تأیید عملیات';
    confirmDialog.querySelector('.ryu-confirm-message').textContent = translateValue(message);
    confirmDialog.querySelector('.ryu-confirm-cancel').textContent = english ? 'Cancel' : 'انصراف';
    confirmDialog.querySelector('.ryu-confirm-accept').textContent = english ? 'Continue' : 'ادامه';
    confirmAction = callback;
    confirmBackdrop.hidden = false;
    confirmDialog.hidden = false;
    body.classList.add('confirm-dialog-open');
    confirmDialog.querySelector('.ryu-confirm-cancel').focus({ preventScroll: true });
  };
  document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (!form) return;
    if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; }
    event.preventDefault();
    openConfirm(form.dataset.confirm || '', () => {
      form.dataset.confirmed = '1';
      if (typeof form.requestSubmit === 'function') form.requestSubmit();
      else form.submit();
    });
  }, true);

  document.addEventListener('error', (event) => {
    const img = event.target;
    if (img instanceof HTMLImageElement && img.matches('img[data-fallback]') && img.dataset.fallback && !img.dataset.fallbackUsed) {
      img.dataset.fallbackUsed = '1';
      img.src = img.dataset.fallback;
    }
  }, true);

  const sheet = document.querySelector('.composer');
  const composerForm = sheet?.querySelector('form');
  const sheetTitle = document.getElementById('sheet-title');
  const actionInput = sheet?.querySelector('input[name="action"]');
  const postIdInput = sheet?.querySelector('input[name="post_id"]');
  const draftIdInput = sheet?.querySelector('input[name="draft_id"]');
  const textarea = sheet?.querySelector('textarea');
  const countEl = document.getElementById('cnt');
  const draftStatus = document.getElementById('draft-save-status');
  let composerMode = 'new';
  let draftTimer = 0;
  let draftSavePromise = null;
  let draftSaveDirty = false;
  let composerSubmitting = false;

  const setDraftStatus = (message) => {
    if (draftStatus) draftStatus.textContent = message;
  };
  const persistDraft = () => {
    if (!composerForm || !textarea || !actionInput || composerMode === 'edit' || (contentTypeSelect && contentTypeSelect.value !== 'normal')) return Promise.resolve(true);
    if (draftSavePromise) {
      draftSaveDirty = true;
      return draftSavePromise;
    }
    const runSaveQueue = async () => {
      let success = true;
      try {
        do {
          draftSaveDirty = false;
          const bodySnapshot = textarea.value;
          const idSnapshot = draftIdInput?.value || '';
          if (!bodySnapshot.trim() && !idSnapshot) break;
          const payload = new FormData(composerForm);
          payload.set('action', 'draft_save');
          payload.set('body', bodySnapshot);
          payload.set('draft_id', idSnapshot);
          setDraftStatus(english ? 'Saving draft…' : 'در حال ذخیره پیش‌نویس…');
          const response = await fetch(window.location.href, {
            method: 'POST', body: payload, credentials: 'same-origin', cache: 'no-store',
            headers: { 'X-Ryu-Ajax': '1', 'Accept': 'application/json' }
          });
          const contentType = (response.headers.get('content-type') || '').toLowerCase();
          if (!contentType.includes('application/json')) throw new Error('Invalid draft response');
          const data = await response.json();
          if (!response.ok || !data || data.ok !== true) throw new Error(data?.message || 'Draft save failed');
          if (draftIdInput && textarea.value === bodySnapshot) draftIdInput.value = String(data.draft_id || '');
          if (textarea.value !== bodySnapshot) draftSaveDirty = true;
          setDraftStatus(data.deleted ? (english ? 'Draft cleared' : 'پیش‌نویس خالی شد') : (english ? 'Draft saved' : 'پیش‌نویس ذخیره شد'));
        } while (draftSaveDirty);
      } catch (error) {
        success = false;
        setDraftStatus(english ? 'Draft could not be saved' : 'ذخیرهٔ پیش‌نویس انجام نشد');
      }
      return success;
    };
    draftSavePromise = runSaveQueue();
    return draftSavePromise.finally(() => { draftSavePromise = null; });
  };
  const scheduleDraftSave = () => {
    if (composerMode === 'edit' || !textarea || (contentTypeSelect && contentTypeSelect.value !== 'normal')) return;
    window.clearTimeout(draftTimer);
    draftTimer = window.setTimeout(() => { persistDraft(); }, 2300);
  };
  const openComposer = (mode = 'new', text = '', id = '') => {
    if (!sheet) return;
    window.clearTimeout(draftTimer);
    composerMode = mode;
    composerSubmitting = false;
    body.classList.add('sheet-open');
    if (contentTypeSelect) contentTypeSelect.value = 'normal';
    const quizToggle = composerForm?.querySelector('[data-quiz-toggle]');
    const correctSelect = composerForm?.querySelector('[data-correct-option]');
    if (quizToggle) quizToggle.checked = false;
    if (correctSelect) correctSelect.value = '';
    updateComposerType();
    if (mode === 'edit') {
      if (sheetTitle) sheetTitle.textContent = english ? `Edit ${ryuTerm}` : `ویرایش ${ryuTerm}`;
      if (actionInput) actionInput.value = 'edit_post';
      if (postIdInput) postIdInput.value = id;
      if (draftIdInput) draftIdInput.value = '';
      if (textarea) textarea.value = text;
      setDraftStatus('');
    } else {
      if (sheetTitle) sheetTitle.textContent = mode === 'draft' ? (english ? 'Continue draft' : 'ادامه پیش‌نویس') : (english ? `New ${ryuTerm}` : `${ryuTerm} تازه`);
      if (actionInput) actionInput.value = 'post';
      if (postIdInput) postIdInput.value = '';
      if (draftIdInput) draftIdInput.value = mode === 'draft' ? id : '';
      if (textarea) textarea.value = mode === 'draft' ? text : '';
      setDraftStatus(english ? 'Auto-save is on' : 'ذخیرهٔ خودکار فعال است');
    }
    if (textarea && countEl) countEl.textContent = textarea.value.length + ' / ' + textarea.maxLength;
    window.setTimeout(() => textarea?.focus(), 200);
    if (mode !== 'edit' && textarea?.value.trim()) scheduleDraftSave();
  };
  const closeComposer = () => {
    if (composerMode !== 'edit' && textarea?.value.trim()) {
      window.clearTimeout(draftTimer);
      persistDraft();
    }
    body.classList.remove('sheet-open');
  };

  document.querySelectorAll('[data-open-composer]').forEach((button) => {
    button.addEventListener('click', () => openComposer());
  });
  document.querySelectorAll('[data-close-composer]').forEach((button) => {
    button.addEventListener('click', closeComposer);
  });
  document.addEventListener('click', (event) => {
    const resume = event.target.closest('[data-open-draft]');
    if (!resume) return;
    openComposer('draft', resume.dataset.draftBody || '', resume.dataset.draftId || '');
  });
  textarea?.addEventListener('input', () => {
    if (countEl) countEl.textContent = textarea.value.length + ' / ' + textarea.maxLength;
    scheduleDraftSave();
  });
  const contentTypeSelect = composerForm?.querySelector('[data-content-type]');
  const pollFields = composerForm?.querySelector('[data-poll-fields]');
  const seriesFields = composerForm?.querySelector('[data-series-fields]');
  const composerTypeRow = composerForm?.querySelector('.composer-type-row');
  const typeDialog = composerForm?.querySelector('[data-type-dialog]');
  const typeBackdrop = composerForm?.querySelector('[data-type-dialog-backdrop]');
  const typeTrigger = composerForm?.querySelector('[data-type-dialog-open]');
  const typeLabel = composerForm?.querySelector('[data-content-type-label]');
  const contentTypeLabels = { normal: 'Ryux معمولی', poll: 'نظرسنجی', series: 'زنجیرهٔ Ryux' };
  const closeTypeDialog = () => {
    if (!typeDialog || !typeBackdrop) return;
    typeDialog.hidden = true;
    typeBackdrop.hidden = true;
    body.classList.remove('composer-type-open');
    typeTrigger?.focus({ preventScroll: true });
  };
  const openTypeDialog = () => {
    if (!typeDialog || !typeBackdrop) return;
    typeDialog.hidden = false;
    typeBackdrop.hidden = false;
    body.classList.add('composer-type-open');
  };
  const updateComposerType = () => {
    const kind = contentTypeSelect?.value || 'normal';
    const syncPanel = (panel, enabled) => {
      if (!panel) return;
      panel.hidden = !enabled;
      panel.querySelectorAll('input,textarea,select').forEach((field, index) => {
        field.disabled = !enabled;
        field.required = enabled && ((field.name === 'poll_options[]' && index < 2) || (field.name === 'series_title') || (field.name === 'series_parts[]' && index === 1));
      });
    };
    syncPanel(pollFields, kind === 'poll');
    syncPanel(seriesFields, kind === 'series');
    const quizToggle = pollFields?.querySelector('[data-quiz-toggle]');
    const quizAnswer = pollFields?.querySelector('[data-quiz-answer]');
    const correctSelect = pollFields?.querySelector('[data-correct-option]');
    const quizEnabled = kind === 'poll' && !!quizToggle?.checked;
    if (quizAnswer) quizAnswer.hidden = !quizEnabled;
    if (correctSelect) { correctSelect.disabled = !quizEnabled; correctSelect.required = quizEnabled; }
    if (quizToggle) quizToggle.disabled = kind !== 'poll';
    const optionInputs = Array.from(pollFields?.querySelectorAll('input[name="poll_options[]"]') || []);
    if (correctSelect) {
      Array.from(correctSelect.options).forEach((option) => {
        if (!option.value) return;
        const source = optionInputs[Number(option.value) - 1];
        option.disabled = !source || !source.value.trim();
        option.textContent = source && source.value.trim() ? source.value.trim().slice(0, 60) : `گزینهٔ ${option.value}`;
      });
      if (correctSelect.selectedOptions[0]?.disabled) correctSelect.value = '';
    }
    if (composerTypeRow) composerTypeRow.hidden = composerMode === 'edit';
    if (typeLabel) typeLabel.textContent = contentTypeLabels[kind] || contentTypeLabels.normal;
    composerForm?.querySelectorAll('[data-content-choice]').forEach((option) => {
      const selected = option.dataset.contentChoice === kind;
      option.classList.toggle('selected', selected);
      option.setAttribute('aria-pressed', selected ? 'true' : 'false');
    });
  };
  typeTrigger?.addEventListener('click', openTypeDialog);
  typeBackdrop?.addEventListener('click', closeTypeDialog);
  composerForm?.querySelector('[data-type-dialog-close]')?.addEventListener('click', closeTypeDialog);
  composerForm?.querySelectorAll('[data-content-choice]').forEach((option) => option.addEventListener('click', () => {
    if (contentTypeSelect) contentTypeSelect.value = option.dataset.contentChoice || 'normal';
    updateComposerType();
    closeTypeDialog();
  }));
  pollFields?.querySelector('[data-quiz-toggle]')?.addEventListener('change', updateComposerType);
  pollFields?.querySelectorAll('input[name="poll_options[]"]').forEach((field) => field.addEventListener('input', updateComposerType));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && typeDialog && !typeDialog.hidden) closeTypeDialog();
  });
  updateComposerType();

  composerForm?.addEventListener('submit', async (event) => {
    if (composerMode === 'edit' || actionInput?.value !== 'post' || composerSubmitting) return;
    window.clearTimeout(draftTimer);
    if (!textarea?.value.trim()) return;
    event.preventDefault();
    composerSubmitting = true;
    const saved = contentTypeSelect?.value === 'normal' ? await persistDraft() : true;
    if (!saved) setDraftStatus(english ? 'Publishing without a saved draft' : 'بدون ذخیرهٔ پیش‌نویس منتشر می‌شود');
    HTMLFormElement.prototype.submit.call(composerForm);
  });

  const popup = document.getElementById('post-popup');
  const popupBg = document.getElementById('popup-bg');
  const closePopup = () => {
    popup?.classList.remove('open');
    popupBg?.classList.remove('open');
  };
  popupBg?.addEventListener('click', closePopup);

  document.addEventListener('click', (event) => {
    const surface = event.target.closest('.post-body-link[data-post-url]');
    if (!surface || event.target.closest('a,button')) return;
    const target = surface.dataset.postUrl;
    if (target) window.location.assign(target);
  });

  const addHidden = (form, name, value) => {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = value;
    form.appendChild(input);
  };

  document.addEventListener('click', (event) => {
    const more = event.target.closest('.more-btn');
    if (!more || !popup) return;
    event.stopPropagation();
    const id = more.dataset.postId || '';
    const bodyText = more.dataset.body || '';
    const isOwner = more.dataset.owner === '1';
    popup.replaceChildren();

    if (isOwner) {
      const editButton = document.createElement('button');
      editButton.type = 'button';
      editButton.dataset.edit = id;
      editButton.dataset.text = bodyText;
      editButton.innerHTML = '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg><span>'+(english?'Edit':'ویرایش')+'</span>';
      popup.appendChild(editButton);
    }

    const form = document.createElement('form');
    form.method = 'post';
    addHidden(form, '_csrf', document.querySelector('input[name="_csrf"]')?.value || '');
    addHidden(form, 'action', 'delete_post');
    addHidden(form, 'post_id', id);
    form.dataset.confirm = english ? 'Delete this Ryust?' : 'این Ryust حذف شود؟';
    const deleteButton = document.createElement('button');
    deleteButton.type = 'submit';
    deleteButton.className = 'danger';
    deleteButton.innerHTML = '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg><span>'+(english?'Delete':'حذف')+'</span>';
    form.appendChild(deleteButton);
    popup.appendChild(form);

    popup.classList.add('open');
    popupBg?.classList.add('open');
    const rect = more.getBoundingClientRect();
    const popupRect = popup.getBoundingClientRect();
    const viewportWidth = document.documentElement.clientWidth;
    const viewportHeight = document.documentElement.clientHeight;
    const left = Math.min(viewportWidth - popupRect.width - 12, Math.max(12, rect.right - popupRect.width));
    const below = rect.bottom + 6;
    const top = below + popupRect.height <= viewportHeight - 12
      ? below
      : Math.max(12, rect.top - popupRect.height - 6);
    popup.style.top = top + 'px';
    popup.style.left = left + 'px';
  });

  document.addEventListener('click', (event) => {
    const editButton = event.target.closest('[data-edit]');
    if (!editButton) return;
    openComposer('edit', editButton.dataset.text || '', editButton.dataset.edit || '');
    closePopup();
  });

  document.addEventListener('click', (event) => {
    if (!event.target.closest('.post-popup') && !event.target.closest('.more-btn')) closePopup();
  });

  document.addEventListener('click', (event) => {
    document.querySelectorAll('.profile-overflow[open]').forEach((menu) => {
      if (!menu.contains(event.target)) menu.open = false;
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      closeComposer();
      closePopup();
      setMenuOpen(false);
      closeFontDialog();
      document.querySelectorAll('.profile-overflow[open]').forEach((menu) => { menu.open = false; });
      if (confirmDialog && !confirmDialog.hidden) closeConfirm(false);
    }
  });

  document.addEventListener('submit', async (event) => {
    const form = event.target.closest('.post-action-form');
    if (!form || form.dataset.serverLike === '1') return;
    const action = form.querySelector('input[name="action"]')?.value || '';
    if (!['like','save_post'].includes(action)) return;
    const button = form.querySelector('button[type="submit"]');
    if (!button || button.disabled) return;

    event.preventDefault();
    button.disabled = true;
    button.setAttribute('aria-busy','true');
    const isLike = action === 'like';
    const stateName = isLike ? 'liked_state' : 'saved_state';
    const currentStateClass = isLike ? 'liked' : 'saved';
    const desiredState = !button.classList.contains(currentStateClass);
    let fallbackRequired = false;
    let safeMessage = '';

    const nativeFallback = () => {
      let stateInput = form.querySelector(`input[name="${stateName}"]`);
      if (!stateInput) {
        stateInput = document.createElement('input');
        stateInput.type = 'hidden';
        stateInput.name = stateName;
        form.appendChild(stateInput);
      }
      stateInput.value = desiredState ? '1' : '0';
      HTMLFormElement.prototype.submit.call(form);
    };

    try {
      const payload = new FormData(form);
      payload.set(stateName, desiredState ? '1' : '0');
      const response = await fetch(form.action || window.location.href, {
        method: 'POST',
        body: payload,
        credentials: 'same-origin',
        headers: {
          'X-Ryu-Ajax': '1',
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        },
        cache: 'no-store'
      });

      const contentType = (response.headers.get('content-type') || '').toLowerCase();
      if (response.redirected || !contentType.includes('application/json')) {
        fallbackRequired = true;
        throw new Error('fallback');
      }

      let data;
      try {
        data = await response.json();
      } catch (_) {
        fallbackRequired = true;
        throw new Error('fallback');
      }

      if (!response.ok || !data || data.ok !== true) {
        if (response.status >= 500) {
          fallbackRequired = true;
          throw new Error('fallback');
        }
        safeMessage = typeof data?.message === 'string' ? data.message :
          (english ? 'Could not update this item. Please try again.' : 'به‌روزرسانی انجام نشد؛ دوباره تلاش کن.');
        throw new Error('handled');
      }

      if (isLike) {
        if (typeof data.liked !== 'boolean' || !Number.isFinite(Number(data.count))) {
          fallbackRequired = true;
          throw new Error('fallback');
        }
        button.classList.toggle('liked', data.liked);
        button.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
        const count = button.querySelector('.action-count');
        if (count) count.textContent = String(Math.max(0, Number(data.count)));
        const label = data.liked ? (english ? 'Liked' : 'پسندیده‌شده') : (english ? 'Like' : 'پسندیدن');
        button.setAttribute('aria-label', label);
        button.title = label;
      } else {
        if (typeof data.saved !== 'boolean') {
          fallbackRequired = true;
          throw new Error('fallback');
        }
        button.classList.toggle('saved', data.saved);
        const label = data.saved ? (english ? 'Remove from saved' : 'حذف از ذخیره‌شده‌ها') : (english ? `Save ${ryuTerm}` : `ذخیره ${ryuTerm}`);
        button.setAttribute('aria-label', label);
        button.title = label;
      }
    } catch (_) {
      if (fallbackRequired || !safeMessage) {
        nativeFallback();
        return;
      }
      notify(safeMessage || (english
        ? 'Something went wrong. Please try again.'
        : 'مشکلی پیش آمد؛ لطفاً دوباره تلاش کن.'));
    } finally {
      button.disabled = false;
      button.removeAttribute('aria-busy');
    }
  }, true);

  document.addEventListener('click', async (event) => {
    const shareButton = event.target.closest('[data-share-post], [data-share-profile]');
    if (!shareButton) return;
    const isProfile = shareButton.hasAttribute('data-share-profile');
    const rawPath = shareButton.dataset.shareUrl || window.location.href;
    const shareUrl = new URL(rawPath, window.location.href).href;
    const shareTitle = isProfile ? (english ? 'Ryu profile' : 'پروفایل در Ryu') : 'Ryu';
    const shareText = isProfile ? (english ? 'View this profile on Ryu' : 'این پروفایل را در Ryu ببین') : (english ? `View this ${ryuTerm}` : `این ${ryuTerm} را ببین`);
    try {
      if (navigator.share) {
        await navigator.share({ title: shareTitle, text: shareText, url: shareUrl });
      } else if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(shareUrl);
        notify(isProfile ? 'پیوند پروفایل کپی شد.' : `پیوند ${ryuTerm} کپی شد.`);
      } else {
        const field = document.createElement('textarea');
        field.value = shareUrl;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        field.select();
        const copied = document.execCommand('copy');
        field.remove();
        notify(copied ? (isProfile ? 'پیوند پروفایل کپی شد.' : `پیوند ${ryuTerm} کپی شد.`) : 'امکان کپی پیوند وجود ندارد.');
      }
    } catch (error) {
      if (!error || error.name !== 'AbortError') notify('اشتراک‌گذاری انجام نشد.');
    }
  });

  const messageHistory = document.getElementById('msg-history');
  if (messageHistory) messageHistory.scrollTop = messageHistory.scrollHeight;
  const messageInput = document.querySelector('.message-composer textarea');
  messageInput?.addEventListener('input', () => {
    messageInput.style.height = 'auto';
    messageInput.style.height = Math.min(messageInput.scrollHeight, 110) + 'px';
  });

  const messageComposer = document.querySelector('.message-composer');
  const replyIdInput = messageComposer?.querySelector('[data-reply-to-id]');
  const replyPreview = messageComposer?.querySelector('[data-reply-preview]');
  const replyPreviewTitle = messageComposer?.querySelector('[data-reply-preview-title]');
  const replyPreviewText = messageComposer?.querySelector('[data-reply-preview-text]');
  const clearMessageReply = () => {
    if (replyIdInput) replyIdInput.value = '';
    if (replyPreview) replyPreview.hidden = true;
    if (messageComposer) messageComposer.classList.remove('has-reply');
  };
  const setMessageReply = (bubble) => {
    if (!bubble || !replyIdInput || !replyPreview) return;
    const id = bubble.dataset.messageId || '';
    const text = bubble.querySelector('.message-text')?.textContent?.trim() || '';
    if (!id) return;
    replyIdInput.value = id;
    if (replyPreviewTitle) replyPreviewTitle.textContent = (english ? 'Reply to ' : 'پاسخ به ') + (bubble.dataset.senderName || '');
    if (replyPreviewText) replyPreviewText.textContent = text.slice(0, 110);
    replyPreview.hidden = false;
    messageComposer.classList.add('has-reply');
    messageInput?.focus({ preventScroll: true });
  };
  messageComposer?.querySelector('[data-cancel-reply]')?.addEventListener('click', clearMessageReply);
  let longPressTimer = 0;
  let longPressBubble = null;
  const cancelLongPress = () => {
    if (longPressTimer) window.clearTimeout(longPressTimer);
    longPressTimer = 0;
    longPressBubble = null;
  };
  messageHistory?.addEventListener('pointerdown', (event) => {
    if (event.pointerType === 'mouse') return;
    const bubble = event.target.closest('.bubble[data-message-id]');
    if (!bubble) return;
    cancelLongPress();
    longPressBubble = bubble;
    longPressTimer = window.setTimeout(() => {
      if (longPressBubble === bubble) {
        setMessageReply(bubble);
        if (navigator.vibrate) navigator.vibrate(12);
      }
      longPressTimer = 0;
    }, 520);
  }, { passive: true });
  ['pointerup','pointercancel','pointerleave'].forEach((name) => messageHistory?.addEventListener(name, cancelLongPress, { passive: true }));
  messageHistory?.addEventListener('contextmenu', (event) => {
    const bubble = event.target.closest('.bubble[data-message-id]');
    if (!bubble) return;
    event.preventDefault();
    setMessageReply(bubble);
  });

  const currentUserId = Number(body.dataset.ryuUser || 0);
  const activeChatId = Number(messageHistory?.dataset.chatWith || 0);
  if (currentUserId > 0) {
    const messageCursorKey = `ryu-last-incoming-${currentUserId}`;
    let lastIncomingId = 0;
    let pollingReady = false;
    let pollingBusy = false;
    try {
      const savedCursor = sessionStorage.getItem(messageCursorKey);
      if (savedCursor && /^\d+$/.test(savedCursor)) {
        lastIncomingId = Number(savedCursor);
        pollingReady = true;
      }
    } catch (error) {  }

    const updateNotificationBadges = (count) => {
      document.querySelectorAll('.nav-notification-link,.account-notifications-link,.mobile-notification-link').forEach((link) => {
        let badge = link.querySelector('.nav-notification-badge');
        if (count < 1) { badge?.remove(); return; }
        if (!badge) {
          badge = document.createElement('span');
          badge.className = 'nav-notification-badge';
          link.appendChild(badge);
        }
        badge.textContent = count > 99 ? '99+' : String(count);
      });
    };
    const updateMessageBadges = (count) => {
      document.querySelectorAll('.mobile-message-link').forEach((link) => {
        let badge = link.querySelector('.nav-message-badge');
        if (count < 1) { badge?.remove(); return; }
        if (!badge) {
          badge = document.createElement('span');
          badge.className = 'nav-message-badge';
          link.appendChild(badge);
        }
        badge.textContent = count > 99 ? '99+' : String(count);
      });
      document.querySelectorAll('.nav a[href*="page=messages"],.account-menu a[href*="page=messages"]').forEach((link) => {
        if (link.classList.contains('mobile-message-link')) return;
        let badge = link.querySelector('.nav-message-badge');
        if (count < 1) { badge?.remove(); return; }
        if (!badge) { badge = document.createElement('span'); badge.className = 'nav-message-badge'; link.appendChild(badge); }
        badge.textContent = count > 99 ? '99+' : String(count);
      });
    };
    const updateConversationPreview = (item, isActiveChat) => {
      const list = document.querySelector('.conversation-list');
      const senderId = Number(item.sender_id || 0);
      if (!list || !senderId) return;
      const href = `?page=messages&with=${senderId}`;
      let link = Array.from(list.querySelectorAll('.conv-item')).find((candidate) => candidate.getAttribute('href') === href);
      const isNew = !link;
      if (!link) {
        list.querySelector('.conversation-empty-list')?.remove();
        link = document.createElement('a');
        link.className = 'conv-item';
        link.href = href;
        const avatar = document.createElement('img');
        avatar.className = 'avatar';
        avatar.width = 48; avatar.height = 48; avatar.alt = '';
        avatar.loading = 'lazy'; avatar.decoding = 'async';
        avatar.src = String(item.avatar || 'avatar-default.svg');
        const copy = document.createElement('span'); copy.className = 'conv-copy';
        const name = document.createElement('b'); name.className = 'conv-name'; name.textContent = String(item.sender_name || item.username || '');
        const preview = document.createElement('small');
        copy.append(name, preview);
        const meta = document.createElement('span'); meta.className = 'conv-meta';
        const time = document.createElement('time'); time.textContent = String(item.created_at || '');
        meta.appendChild(time);
        link.append(avatar, copy, meta);
        list.prepend(link);
        const count = document.querySelector('.conversation-count');
        if (count) count.textContent = String(Number(count.textContent || 0) + 1);
      }
      const preview = link.querySelector('.conv-copy small');
      if (preview) {
        const bodyText = String(item.body || '').replace(/\s+/g, ' ').trim();
        preview.textContent = bodyText.length > 45 ? bodyText.slice(0, 45) + '…' : bodyText;
        preview.dir = 'auto';
      }
      const time = link.querySelector('.conv-meta time');
      if (time) time.textContent = String(item.created_at || '');
      let badge = link.querySelector('.unread-badge');
      if (isActiveChat) {
        badge?.remove();
      } else {
        const previous = badge ? Number.parseInt(badge.textContent, 10) || 0 : 0;
        if (!badge) { badge = document.createElement('i'); badge.className = 'unread-badge'; link.querySelector('.conv-meta')?.appendChild(badge); }
        badge.textContent = previous >= 99 ? '99+' : String(previous + 1);
      }
      if (isNew && isActiveChat) link.classList.add('active');
    };

    const appendPlainText = (container, value) => {
      container.appendChild(document.createTextNode(String(value || '')));
    };
    const appendSafeMessageText = (container, rawText) => {
      const source = String(rawText || '');
      const tokenPattern = /(?<![\p{L}\p{N}_@])(?:https?:\/\/|www\.)[^\s<>]+|(?<![\p{L}\p{N}_@])(?:[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?\.)+[A-Za-z]{2,}(?:\/[^\s<>]*)?|(?<![\p{L}\p{N}_@])@[A-Za-z0-9_]{2,24}|(?<![\p{L}\p{N}_@])@[0-9]{1,20}|(?<![\p{L}\p{N}_#])#[\p{L}\p{N}_]{2,40}/gu;
      let cursor = 0;
      for (const match of source.matchAll(tokenPattern)) {
        const start = match.index ?? 0;
        let token = match[0];
        if (start > cursor) appendPlainText(container, source.slice(cursor,start));
        if (/^(?:https?:\/\/|www\.)/i.test(token)) {
          const trimmed = token.replace(/[.,!?;:،؛)\]}»]+$/u, '');
          const tail = token.slice(trimmed.length);
          let href = /^https?:\/\//i.test(trimmed) ? trimmed : 'https://' + trimmed;
          try {
            const parsed = new URL(href);
            if (['http:','https:'].includes(parsed.protocol) && parsed.hostname) {
              const link = document.createElement('a');
              link.href = parsed.href; link.target = '_blank'; link.rel = 'nofollow noopener noreferrer';
              link.textContent = trimmed; container.appendChild(link);
            } else appendPlainText(container, trimmed);
          } catch { appendPlainText(container, trimmed); }
          if (tail) appendPlainText(container, tail);
        } else {
          const link = document.createElement('a');
          if (token.startsWith('@')) {
            const identity = token.slice(1);
            link.href = '?page=profile&u=' + encodeURIComponent(identity);
            link.className = 'mention-link';
          } else {
            link.href = '?page=hashtag&tag=' + encodeURIComponent(token.slice(1));
            link.className = 'hashtag-link';
          }
          link.textContent = token;
          container.appendChild(link);
        }
        cursor = start + match[0].length;
      }
      if (cursor < source.length) appendPlainText(container, source.slice(cursor));
    };

    const appendIncomingMessage = (item) => {
      if (!messageHistory || Number(item.sender_id) !== activeChatId) return false;
      if (messageHistory.querySelector(`[data-message-id="${Number(item.id)}"]`)) return true;
      const wasNearBottom = messageHistory.scrollHeight - messageHistory.scrollTop - messageHistory.clientHeight < 120;
      const row = document.createElement('div');
      row.className = 'message-row other-row';
      row.dataset.messageId = String(item.id);
      const bubble = document.createElement('div');
      bubble.className = 'bubble other';
      bubble.dataset.messageId = String(item.id);
      bubble.dataset.senderName = String(item.sender_name || '');
      if (item.reply && item.reply.text) {
        const quote = document.createElement('div');
        quote.className = 'message-reply-quote';
        const quoteTitle = document.createElement('small');
        quoteTitle.textContent = (english ? 'Reply to ' : 'پاسخ به ') + String(item.reply.sender || '');
        const quoteText = document.createElement('span');
        quoteText.textContent = String(item.reply.text);
        quote.append(quoteTitle, quoteText);
        bubble.appendChild(quote);
      }
      const text = document.createElement('div');
      text.className = 'message-text';
      text.dir = 'auto';
      appendSafeMessageText(text, item.body);
      const time = document.createElement('small');
      time.textContent = String(item.created_at || '');
      bubble.append(text, time);
      row.appendChild(bubble);
      messageHistory.appendChild(row);
      if (wasNearBottom) messageHistory.scrollTop = messageHistory.scrollHeight;
      return true;
    };

    const pollMessages = async (seed = false) => {
      if (pollingBusy || document.visibilityState !== 'visible') return;
      pollingBusy = true;
      try {
        const params = new URLSearchParams({ page: 'message_updates' });
        if (seed || !pollingReady) params.set('seed', '1');
        else params.set('after', String(lastIncomingId));
        if (activeChatId > 0) params.set('with', String(activeChatId));
        const response = await fetch(`${window.location.pathname}?${params.toString()}`, {
          credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json', 'X-Ryu-Ajax': '1' }
        });
        if (!response.ok) return;
        const data = await response.json();
        if (!data || data.ok !== true) return;
        updateNotificationBadges(Number(data.notification_count || 0));
        updateMessageBadges(Number(data.unread_message_count || 0));
        const latest = Number(data.latest_incoming_id || 0);
        if (!pollingReady || data.seed) {
          lastIncomingId = latest;
          pollingReady = true;
          try { sessionStorage.setItem(messageCursorKey, String(lastIncomingId)); } catch (error) {  }
          return;
        }
        const incoming = Array.isArray(data.messages) ? data.messages : [];
        incoming.forEach((item) => {
          const isOpenChatMessage = appendIncomingMessage(item);
          updateConversationPreview(item, isOpenChatMessage);
          if (isOpenChatMessage) messageHistory?.setAttribute('data-last-message-id', String(item.id));
          lastIncomingId = Math.max(lastIncomingId, Number(item.id || 0));
        });
        const activePage = new URL(window.location.href).searchParams.get('page') || 'home';
        const activelyViewingMessages = activePage === 'messages' && document.visibilityState === 'visible' && document.hasFocus();
        if (!activelyViewingMessages && incoming.length === 1) {
          const senderName = String(incoming[0].sender_name || incoming[0].username || (english ? 'A user' : 'یک کاربر'));
          notify((english ? 'New message from ' : 'پیام تازه از ') + senderName);
        } else if (!activelyViewingMessages && incoming.length > 1) {
          notify(english ? `${incoming.length} new messages` : `${incoming.length} پیام تازه داری`);
        }
        if (incoming.length < 30) lastIncomingId = Math.max(lastIncomingId, latest);
        try { sessionStorage.setItem(messageCursorKey, String(lastIncomingId)); } catch (error) {  }
      } catch (error) {
      } finally {
        pollingBusy = false;
      }
    };
    pollMessages(!pollingReady);
    window.setInterval(() => pollMessages(false), 30000);
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') pollMessages(false);
    });
  }
})();

(() => {
  const body = document.body;
  if (!body) return;
  const userId = Number(body.dataset.ryuUser || 0);
  const publicKey = body.dataset.pushPublicKey || '';
  if (!userId || !publicKey) return;
  if (!window.isSecureContext || !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return;

  const english = document.documentElement.dataset.lang === 'en';
  const modal = document.getElementById('ryu-push-permission');
  const modalStatus = modal?.querySelector('[data-push-modal-status]');
  const statusLabel = document.querySelector('[data-push-status]');
  const enableButtons = Array.from(document.querySelectorAll('[data-push-enable], [data-push-request]'));
  const laterButton = modal?.querySelector('[data-push-later]');
  const csrf = document.querySelector('[data-push-csrf]')?.value || '';
  const pushEnabled = body.dataset.pushEnabled !== '0';
  const dismissKey = 'ryu-push-prompt-dismissed-until-' + userId;
  const syncKey = 'ryu-push-synced-' + userId;

  const setStatus = (message) => {
    if (statusLabel) statusLabel.textContent = message;
    if (modalStatus) modalStatus.textContent = message;
  };
  const showModal = () => { if (modal) modal.hidden = false; };
  const hideModal = () => { if (modal) modal.hidden = true; };
  const dismissPrompt = () => {
    try { localStorage.setItem(dismissKey, String(Date.now() + 30 * 24 * 60 * 60 * 1000)); } catch (_) {}
    hideModal();
  };
  const base64UrlToBytes = (value) => {
    const padding = '='.repeat((4 - value.length % 4) % 4);
    const normalized = (value + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = atob(normalized);
    const output = new Uint8Array(raw.length);
    for (let i = 0; i < raw.length; i++) output[i] = raw.charCodeAt(i);
    return output;
  };
  const registerWorker = () => navigator.serviceWorker.register('./sw.js?v=20261215-push5', { scope: './' });
  const saveSubscription = async (subscription, force = false) => {
    let lastSync = null;
    try { lastSync = JSON.parse(localStorage.getItem(syncKey) || 'null'); } catch (_) {}
    const endpoint = String(subscription?.endpoint || '');
    if (!force && lastSync && lastSync.endpoint === endpoint && Number(lastSync.at) > 0
      && Date.now() - Number(lastSync.at) < 12 * 60 * 60 * 1000) return true;
    if (!csrf) throw new Error('Missing CSRF token');
    const payload = new FormData();
    payload.append('_csrf', csrf);
    payload.append('action', 'push_subscribe');
    payload.append('subscription', JSON.stringify(subscription.toJSON()));
    const response = await fetch('index.php', {
      method: 'POST', body: payload, credentials: 'same-origin', cache: 'no-store',
      headers: { 'X-Ryu-Ajax': '1', 'Accept': 'application/json' }
    });
    const data = await response.json();
    if (!response.ok || !data || data.ok !== true) throw new Error(data?.message || 'Subscription save failed');
    try { localStorage.setItem(syncKey, JSON.stringify({ at: Date.now(), endpoint })); } catch (_) {}
    return true;
  };
  const ensureSubscription = async (forceSync = false) => {
    const registration = await registerWorker();
    let subscription = await registration.pushManager.getSubscription();
    if (!subscription) {
      subscription = await registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: base64UrlToBytes(publicKey)
      });
      forceSync = true;
    }
    await saveSubscription(subscription, forceSync);
    setStatus(english ? 'This device is ready to receive notifications.' : 'این دستگاه برای دریافت اعلان آماده شد.');
  };
  const requestPermissionFromClick = () => {
    let permissionPromise;
    try {
      permissionPromise = Notification.permission === 'default'
        ? Notification.requestPermission()
        : Promise.resolve(Notification.permission);
    } catch (error) {
      setStatus(english ? 'Could not request notification permission.' : 'درخواست مجوز اعلان انجام نشد.');
      return;
    }
    setStatus(english ? 'Waiting for browser permission…' : 'در انتظار مجوز مرورگر…');
    permissionPromise.then(async (permission) => {
      if (permission !== 'granted') {
        setStatus(permission === 'denied'
          ? (english ? 'Permission was denied. Change it in browser site settings.' : 'مجوز اعلان در مرورگر رد شده است؛ آن را از تنظیمات سایت در مرورگر فعال کن.')
          : (english ? 'Enable browser permission to receive notifications.' : 'برای دریافت اعلان‌ها، ابتدا مجوز مرورگر را فعال کن.'));
        return;
      }
      await ensureSubscription(true);
      try { localStorage.removeItem(dismissKey); } catch (_) {}
      hideModal();
    }).catch((error) => {
      setStatus(error?.message || (english ? 'Could not enable notifications.' : 'فعال‌سازی اعلان‌ها انجام نشد.'));
    });
  };

  enableButtons.forEach((button) => button.addEventListener('click', requestPermissionFromClick));
  laterButton?.addEventListener('click', dismissPrompt);
  modal?.addEventListener('click', (event) => { if (event.target === modal) dismissPrompt(); });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && modal && !modal.hidden) dismissPrompt(); });

  if (Notification.permission === 'denied') {
    setStatus(english ? 'Permission was denied. Change it in browser site settings.' : 'مجوز اعلان در مرورگر رد شده است؛ آن را از تنظیمات سایت در مرورگر فعال کن.');
    return;
  }
  if (Notification.permission === 'granted') {
    setStatus(!pushEnabled
      ? (english ? 'Permission is granted, but push delivery is disabled in Ryu settings.' : 'مجوز اعلان فعال است؛ ارسال Push در تنظیمات Ryu خاموش است.')
      : (english ? 'Notification permission is granted.' : 'مجوز اعلان فعال است.'));
    registerWorker().then(async (registration) => {
      const subscription = await registration.pushManager.getSubscription();
      if (subscription) await saveSubscription(subscription, false);
      else if (pushEnabled) await ensureSubscription(false);
    }).catch((error) => console.warn('Ryu Push initialization failed:', error));
    return;
  }
  if (pushEnabled) {
    let dismissedUntil = 0;
    try { dismissedUntil = Number(localStorage.getItem(dismissKey) || 0); } catch (_) {}
    if (dismissedUntil <= Date.now()) window.setTimeout(showModal, 700);
  }
  registerWorker().catch((error) => console.warn('Ryu service worker registration failed:', error));
})();



(() => {
  if (!document.body.classList.contains('message-thread-open')) return;
  const viewport = window.visualViewport;
  const syncHeight = () => {
    const height = Math.max(160, Math.round(viewport ? viewport.height : window.innerHeight));
    const offset = Math.max(0, Math.round(viewport ? viewport.offsetTop : 0));
    document.documentElement.style.setProperty('--ryu-visual-height', height + 'px');
    document.documentElement.style.setProperty('--ryu-visual-offset', offset + 'px');
  };
  syncHeight();
  window.addEventListener('resize', syncHeight, { passive:true });
  if (viewport) {
    viewport.addEventListener('resize', syncHeight, { passive:true });
    viewport.addEventListener('scroll', syncHeight, { passive:true });
  }
  const input = document.querySelector('.message-composer textarea');
  input?.addEventListener('focus', () => { syncHeight(); window.setTimeout(syncHeight, 100); window.setTimeout(syncHeight, 300); });
})();
