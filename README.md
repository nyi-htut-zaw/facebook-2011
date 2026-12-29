# Facebook Classic (2010–2011 3-Column Edition) — Pure PHP + PostgreSQL

2010–2011 ခုနှစ် **Classic 3-Column Facebook** ၏ UI ဒီဇိုင်း၊ Project Structure၊ Language (**Pure PHP 8 + Classic HTML/CSS + Vanilla JS/AJAX**) နှင့် Features အားလုံးအတိုင်း Modern Framework များမသုံးဘဲ တစ်ပုံစံတည်း ပြန်လည်တည်ဆောက်ထားပြီး Database အနေဖြင့် **PostgreSQL (`pdo_pgsql`)** ကို အသုံးပြုထားပါသည်။

---

## ပါဝင်သော 2010–2011 Classic Features အပြည့်အစုံ

1. **Top `#3B5998` Global Blue Bar & 3 Notification Jewels**
   - **Friend Requests Jewel**, **Messages Jewel**, **Notifications Globe Jewel** (Live Red Counter Badges + Interactive Popover Menus)
   - **Instant Search Box** (ရိုက်ထည့်လိုက်သည်နှင့် People, Groups များကို AJAX Autocomplete ပြသပေးသည်)
   - **`Home` | `Profile` | `Account ▾`** Dropdown Menu
2. **Left Sidebar Navigation & `Friends on Chat` Mosaic**
   - Mini Profile Block (`50x50` Photo + Name + `Edit My Profile`)
   - `News Feed`, `Messages`, `Events`, `Photos`, `Friends` + `#D8DFEA` Unread Count Pills
   - Joined `Groups` (`Softs Off Work`, `Guitar Players Club`, `RCC Institute of IT...`, `Create Group...`, `See All`)
   - `Pages`, `App Requests`, `Game Requests`, `Find Friends`
   - **`Friends on Chat` Mosaic Grid** — Live Filter Input ပါဝင်ပြီး မည်သည့် သူငယ်ချင်းပုံကိုမဆို နှိပ်လိုက်သည်နှင့် အောက်ခြေညာဘက် **Live Chat Window** ပွင့်လာပါမည်
3. **Center News Feed (`Top News · Most Recent`) & Multi-Mode Publisher**
   - `Top News` (Like + Comment အများဆုံး အလိုက် စီပေးခြင်း) နှင့် `Most Recent` (အချိန်အလိုက် စီပေးခြင်း)
   - **`Share: Status | Photo | Link | Video`** Multi-Mode Publisher + Privacy Selector (`Everyone`, `Friends of Friends`, `Friends Only`)
   - **`#EDEFF4` Comment & Like Threads** — Instant AJAX Like/Unlike, `"View all X comments"` inline ချဲ့ကြည့်ခြင်း, Comment တစ်ခုချင်းစီကိုပါ `Like` ပေးနိုင်ခြင်း နှင့် `"Write a comment..."` Box
4. **Right Sidebar Widgets ၅ ခု**
   - **`Events`**: `"What are you planning?"` Quick Event Planner + Event Invitations + Upcoming Events + Friends' `Birthdays`
   - **`Find More Friends`**: Mutual Friends ပေါ်မူတည်၍ တွက်ချက်ထားသော 6-Photo Strip + `Find Friends`
   - **`Sponsored` (`Create an Ad`)**: Iconic `0.facebook.com` Blue Card အပါအဝင် ကိုယ်ပိုင် Sponsored Ad အသစ်များ ဖန်တီးနိုင်ခြင်း (`ads.php`)
   - **`Requests`**: Friend Requests, Group Invitations, Page Suggestions, Application & Game Requests
   - **`Pokes`**: `👉 Name · Poke Back` နှင့် `×` Dismiss
5. **Docked Bottom-Right Real-Time Live Chat Bar (`👤• Chat`)**
   - Browser Tab နှစ်ခုဖြင့် အကောင့်နှစ်ခု ဝင်ပြီး အပြန်အလှန် Real-Time Live Chat ပြောနိုင်သည် (`ajax.php` PostgreSQL polling)
6. **2010–2011 Profile (`Wall`, `Info`, `Photos`, `Friends`) & 5-Photo Photostream Header**
7. **Screen Responsive Design** — Desktop (`980px` 3-Column), Tablet (`2-Column`) နှင့် Mobile Phone (`1-Column` + `☰` Left Drawer) အားလုံးတွင် အပြည့်အဝ အလုပ်လုပ်သည်

---

## Run နည်း

- `start.bat` ကို Double-click နှိပ်ပါ (သို့မဟုတ် `.\start.bat` ဟု run ပါ)။
- Browser တွင် `http://localhost:8080` ကို ဖွင့်ပြီး Landing Page ညာဘက်ရှိ **`Sign Up`** Form မှ ပထမဆုံး User Account ကို ကိုယ်တိုင် စတင်ဖွင့်လှစ် အသုံးပြုနိုင်ပါသည်။
- Database ကို အသစ်ပြန်ချ (Clean Reset) လိုပါက `.\setup_db.bat --reset` ကို run နိုင်ပါသည် (Demo Users များ မပါဝင်ဘဲ အခြေခံ System Tables နှင့် Metadata များသာ သန့်ရှင်းစွာ ဆောက်ပေးပါမည်)။
