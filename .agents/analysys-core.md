# วิเคราะห์ Framework Seti 4.00 (`core`)

> ขอบเขต: วิเคราะห์**ทั้งโฟลเดอร์ `core`** ไล่ตามขั้นตอนการทำงานจริงทุกชั้น — entry point, bootstrap/init, controller/routing, config, DB layer ทั้ง 3 ชั้น, session/auth, model, view, widget, core modules (`core/modules/*`), assets/template, `upgrade/`, `po/`, `js/`, `css/`, `external/` และไฟล์ประกอบ (`.bruno`, `.github`, `.vscode`) — ไม่รวมโฟลเดอร์ `modules` ภายนอก core
> เวอร์ชันที่ตรวจ: core `4.5` (code 71, release 2026-12-09 ใน [core.php](./core.php)) · เป้าหมาย PHP 8.5
> วันที่วิเคราะห์: 2026-12-09

---

## 1. วิเคราะห์โครงสร้างการทำงาน

### 1.1 Entry point และลำดับการ bootstrap

ทุกเว็บไซต์ใช้ไฟล์ `index.php` ที่โฟลเดอร์เว็บไซต์เป็นจุดเริ่มต้นเพียงไฟล์เดียว:

```php
<?php
define('_CORE_SWITCH_ENABLED', false);
$include_path = ['/server/folder/seti4', '/local/folder/seti4', ini_get('include_path')];
ini_set('include_path', implode(PATH_SEPARATOR, $include_path));
require 'core/core.php';
controller();
?>
```

ลำดับการทำงานจริง:

| ขั้น | ไฟล์/ฟังก์ชัน | หน้าที่ |
|---|---|---|
| 1 | [core.php](./core.php) | กำหนด `_CORE_FOLDER`, `_CORE_CONTROLLER_FILE`, `_CORE_LIB_FILE`, `_CORE_INIT_FILE`, `_CORE_MODULE_FOLDER`; ตั้งค่าเริ่มต้น `cfg('core.version*')`; ติดตั้ง `sgErrorHandler`, `sgShutdown`, `sg_autoloader`; ตั้ง session GC |
| 2 | `coreSwitch()` ใน [core.php](./core.php) | (ปิดเป็นค่าเริ่มต้น) สลับโฟลเดอร์ core จาก `?core=` / cookie `core` |
| 3 | `requestString()` ใน [core.php](./core.php) | แกะ request path จากคีย์แรกของ `$_GET` / `QUERY_STRING` (รูปแบบ `?module/path`) |
| 4 | ส่วนต้นของ [core.php](./core.php) | เสิร์ฟไฟล์ `js/`/`css/` ตรง, บล็อกนามสกุลตรง (`php`, `html`, `jpg`, …) ด้วย 404, มิฉะนั้น `require` controller + function + init |
| 5 | [class.core.init.php](./lib/class.core.init.php) | หา domain/protocol, สร้าง `$R = new R()`, โหลดไลบรารีชุดหลัก (`lib.define`, `lib.base`, `lib.function`, `lib.sg`, `class.common`, `class.module`, DB engines, `class.view`, `class.sg`, `class.poison`, model หลัก, `widget.systems`), โหลด config, เชื่อม DB, เริ่ม session (DB handler), `rateLimit()`, `UserModel::checkLogin()`, ตรวจสถานะเว็บ (maintenance), counter, theme, โหลด `init/*.php` ในโฟลเดอร์ config |
| 6 | `controller()` → `SgCore::processController()` ใน [class.core.controller.php](./lib/class.core.controller.php) | หาเมนู/alias, โหลด manifest, เรียก page/api, ประกอบ template และ widget, ส่งออก HTML/JSON |

หมายเหตุ: ถ้า `$_SERVER['SERVER_SOFTWARE'] === 'FrankenPHP'` [core.php](./core.php) จะ `return` ทันทีหลังตั้ง autoloader — แปลว่าโหมด worker ของ FrankenPHP ใช้สคริปต์ worker แยกต่างหาก ไม่ผ่านลำดับข้างบนโดยตรง (ดูข้อ 5.1)

### 1.2 Request lifecycle

```mermaid
flowchart TD
    A["index.php<br/>include_path + require core.php"] --> B["core.php<br/>constants, error handler, autoloader, cfg defaults"]
    B --> C{"request เป็น js/css<br/>หรือนามสกุลต้องห้าม?"}
    C -->|ใช่| D["loadJS() / 404"]
    C -->|ไม่| E["class.core.init.php<br/>domain, $R, libs, config, DB, session"]
    E --> F["checkLogin()<br/>cookie / Bearer / POST token / Google"]
    F --> G["SgCore::processController()"]
    G --> H{"home / splash / api / url_alias / menu?"}
    H --> I["processMenu()<br/>access + verify + rightToBuild"]
    I --> J["loadResourceFile()<br/>ค้นไฟล์ page./api./widget./model. ตาม convention"]
    J --> K["Page class build() หรือ legacy function page_*($self)"]
    K --> L["Template tpl.*.php + process_widget/processVariable"]
    L --> M["HTML หรือ apiSuccess/apiError JSON"]
```

### 1.3 การ routing และ Resource Resolver

หัวใจของ framework คือ `SgCore::loadResourceFile()` ใน [class.core.controller.php](./lib/class.core.controller.php) ซึ่งแปลงชื่อเชิงตรรกะเป็นไฟล์จริงตาม convention:

| Prefix | ตัวอย่าง | ค้นหาใน | วิธีเรียก |
|---|---|---|---|
| `page.` | `page.flood.cam.list` | `modules/<m>/[<sub>/[<action>/]]`, `modules/<m>/default`, core modules, template override | class `…Page` → `build()` หรือฟังก์ชันเดิม |
| `api.` | `api.flood.cam.get` | `modules/<m>/[<sub>/]api`, core `modules/api` | class `…Api` |
| `widget.` | `widget.table` | `modules/<m>/widget`, `core/widget` | `widget_<name>()` หรือ class ที่มี `build()` |
| `model.` / `r.` (deprecated) | `model.user` | `modules/<m>/model`, `core/model` | class / ฟังก์ชัน `r_*` |
| `view.` (deprecated) | `view.signform` | `modules/<m>/default`, `core/view` | `view_*()` / class `View…` |
| `manifest.` / `module.` | `manifest.flood`, `module.flood.init` | `modules/<m>`, `core/modules/<m>` | โหลดไฟล์ manifest/init ของโมดูล |
| `asset:` / `package:` | `asset:flood/…` | `modules/<m>/assets` | อ่านเนื้อไฟล์ตรง |

คุณสมบัติสำคัญของ resolver:

- **ลำดับการค้นหาแบบหลายชั้น**: โฟลเดอร์เว็บไซต์ (`./modules/...`) → template override (`modules/<m>/template/<theme>/...`) → core modules (`core/modules/...`) → core กลาง (`core/model`, `core/widget`, `core/view`) ทำให้เว็บไซต์ทับไฟล์ของ core ได้โดยไม่แก้ core
- **รองรับทั้ง class และ function**: ไฟล์ที่ `return __NAMESPACE__` หรือประกาศ class ใหม่จะถูกตรวจจับด้วย `get_declared_classes()` diff แล้วสร้าง instance เรียก `build()`; ถ้าไม่มี class จะเรียกฟังก์ชันตามชื่อที่สร้างจาก package name
- **Cache ในหน่วยความจำ**: `static $loadFiles`, `$resolvedClass`, `$loadCfg` กันการโหลดซ้ำและโหลด `conf.<module>.json` ครั้งเดียวต่อโมดูล
- **Routing หลักไม่ได้มาจากไฟล์ route** แต่มาจากตารางเมนูใน DB (`menu()` ใน [class.core.function.php](./lib/class.core.function.php)) และตาราง `url_alias` — `processController()` ตรวจ `api/` prefix, โหลด `manifest.system` + manifest ของโมดูลแรกของ path, แปลง alias, แล้วจึงหาเมนู; `processMenu()` ตัด path เป็นชิ้น ๆ จากท้ายสุดเพื่อหาไฟล์ page ที่ตรงที่สุด (fallback แบบไล่ตัด segment)

### 1.4 การตรวจสอบสิทธิ์ก่อนแสดงหน้า

`processMenu()` ใน [class.core.controller.php](./lib/class.core.controller.php) มีด่านซ้อนกัน 3 ชั้นก่อนเรียก `build()`:

1. `verify` — ถ้าเมนูกำหนด `options.verify` จะโหลด model มาตรวจสอบ คืน `false` = 403, คืน string = แสดงข้อความนั้นแทนหน้า
2. `access` — `user_access($auth_code)` ใน [class.core.function.php](./lib/class.core.function.php) เทียบ role ของผู้ใช้กับตาราง role จาก config (`anonymous`, `member`, role เฉพาะผู้ใช้, `roles_user` รายคน) โดย `uid == 1` และ role `admin` ผ่านทุกด่าน
3. `rightToBuild()` — ถ้า Page class มีเมธอดนี้ จะถูกเรียกก่อน `build()` และใช้ Reflection ยืนยันว่า `buildMethod` เป็น `public`

### 1.5 Config

Config ถูกเก็บใน static array ของ `cfg()` ใน [core.php](./core.php) และโหลดจากหลายแหล่งตามลำดับ (แหล่งหลังทับแหล่งก่อน):

1. ค่าเริ่มต้นใน [core.php](./core.php) (`core.version`, `core.folder`, …)
2. `conf.default.php` ใน `core/assets/conf` และ `conf.core.json` ในโฟลเดอร์ config ของเว็บไซต์ (`initConfig()` ใน [core.php](./core.php))
3. `conf.web.php` (ไฟล์ PHP ที่ถูก `include` — เป็นโค้ดโดยตรง) และ `conf.local` ทับอีกครั้ง
4. ค่าในตาราง variable ของ DB ผ่าน `cfg_db()` ใน [class.core.function.php](./lib/class.core.function.php) (โหลดใน init ผ่าน `SgCore::loadConfig(cfg_db())`)
5. `conf.<module>.json` / `conf.local.<module>.json` ต่อโมดูลเมื่อ resolver โหลดโมดูลนั้นครั้งแรก

นอกจากนี้ยังมี `$R` (class `R` ใน [class.core.controller.php](./lib/class.core.controller.php)) เป็น "resource bag" ระดับ request เก็บ `request`, `user`, `setting`, `options`, `timer`, `DB`, `myDb`, `appAgent` ฯลฯ และเข้าถึงผ่าน `R('key')` / `R()->key` ใน [class.core.function.php](./lib/class.core.function.php)

### 1.6 ชั้นข้อมูล (Database)

มี 2 ชั้นซ้อนกัน:

- **ชั้นใหม่ — `Softganz\DB`** ใน [class.db.php](./lib/class.db.php): facade แบบ static `DB::select()` / `DB::query()` รองรับทั้งแบบ array (`[sql, '%WHERE%' => [...], 'var' => [...], 'options' => [...]]`) และ named arguments; เลือก engine จาก scheme ของ `cfg('db')` (`mysql://` → MariaDB, `progress://` → ProgressDB) ผ่าน `DbEngineInterface` ใน [interface.db.engine.php](./interface/interface.db.engine.php)
- **Engine MariaDB** ใน [class.db.engine.mariadb.php](./lib/class.db.engine.mariadb.php): ใช้ PDO (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`), แทนที่ `%table%` ด้วยชื่อตารางจริงจาก mapping ของ `db()`, แทนที่ `%WHERE%` ด้วยเงื่อนไขที่ประกอบจาก array, และแทนที่ตัวแปร `:key` ด้วยค่าที่ผ่าน `PDO::quote()` แล้วแทรกเข้า SQL ด้วย `preg_replace` (ไม่ใช่การ bind แบบ prepared statement จริงในเส้นทางหลัก)
- **ชั้นเดิม — `MyDb`** ใน [class.mydb.php](./lib/class.mydb.php): wrapper บน mysqli ที่ init ยังคงสร้างคู่ขนาน (`R('myDb', new MyDb(cfg('db')))` ใน [class.core.init.php](./lib/class.core.init.php)) เพื่อความเข้ากันได้กับโค้ดเก่า

ผลลัพธ์ของ `DB::select()` เป็น object `DbSelect` ที่มี `count`, `items`, `foundRows` (เมื่อใช้ `SQL_CALC_FOUND_ROWS`) หรือเป็นแถวเดียวเมื่อ SQL มี `LIMIT 1`; `DB::query()` คืน `DbQuery` ที่มี `insertId()` และ `rowCount()`

### 1.7 Session และการยืนยันตัวตน

- **Session เก็บใน DB**: class `Session` ใน [class.common.php](./lib/class.common.php) implement `SessionHandlerInterface` อ่าน/เขียนตาราง `%session%` ด้วย prepared statement จริง และลงทะเบียนใน init ก่อน `session_start()`
- **Login หลัก**: `UserModel::checkLogin()` ใน [model.user.php](./model/model.user.php) ตรวจตามลำดับ: POST `username`/`password` → Google credential → `Authorization: Bearer` → POST `token` → cookie คู่ (`cfg('cookie.id')` + `cfg('cookie.u')`) โดยข้อมูลผู้ใช้ถูก cache ในตาราง cache ด้วยคีย์ `user:<sessionId>` และต่ออายุทุกครั้งที่ใช้งาน
- **Token**: `signInProcess()` สร้าง JWT (HS256, class `Jwt` ใน [class.common.php](./lib/class.common.php)) เก็บ `uid`, `username`, `roles`, `exp` ใส่ cookie ผ่าน `setUserCookie()` ซึ่งตั้ง `secure`, `httponly`, `samesite=Lax` ไว้ถูกต้อง
- **Rate limit / ban**: `rateLimit()` ใน [class.core.function.php](./lib/class.core.function.php) นับจำนวน request ต่อ IP ใน session (ค่าเริ่มต้นจาก config ระบบ) และ `banRequest()` ใน init บล็อก IP/hostname ที่อยู่ในบัญชีแบน

### 1.8 Template และ Widget

- Template ค้นหาด้วย `SgCore::getTemplate()` จากโฟลเดอร์ theme (`cfg('theme.template')` + `<theme>/` และ `default/`) ในรูปแบบ `tpl.<name>.php`
- Widget มี 2 กลไก: (1) แท็ก `<div class="widget …">` ใน HTML ถูกแทนที่โดย `process_widget()` ใน [class.core.function.php](./lib/class.core.function.php) → `SgCore::loadWidget()`; (2) Page widget class ที่คืน object มี `build()` (และอาจมี `rightToBuild()`)
- `processVariable()` แทนที่ `{$var}`, `{url:…}`, `{tr:…}` ในเนื้อหา โดยข้ามเนื้อหาใน `<textarea>`/`<pre>`
- หน้าเว็บสมัยใหม่ใช้ Page class ที่ extend `\Page` และคืน `\Scaffold` ส่วนหน้าเก่าใช้ฟังก์ชัน `function xxx($self)` — ทั้งสองแบบยังทำงานร่วมกันผ่าน resolver เดียวกัน

### 1.9 การจัดการข้อผิดพลาด

- `sgErrorHandler()` + `sgShutdown()` ใน [core.php](./core.php) ดัก error/fatal ทั้งระบบ, บันทึก log ผ่าน `sgSendLog()`, และแสดงหน้า error ผ่าน `showError()` ซึ่งจำกัด template ไว้ใน whitelist (`404`, `error`, `fatal`, `access_denied`) และ escape ค่าจาก request (`Url`, `ServerName`, `RequestUri`) แล้ว
- รายละเอียดเชิงลึก (backtrace, SQL ของ DB error) แสดงเฉพาะผู้ใช้ `uid == 1` หรือมีสิทธิ์ `access debugging program`
- API ใช้ `apiSuccess()` / `apiError()` ใน [class.core.function.php](./lib/class.core.function.php) คืน object ที่มี `responseCode` และตั้ง HTTP status ผ่าน `_HTTP_*` constants

---

## 2. วิเคราะห์แนวทางการออกแบบ Framework

### 2.1 ปรัชญาการออกแบบ

Seti เป็น **CMS/framework แบบ module-centric, convention-over-configuration** ที่พัฒนามาตั้งแต่ปี 2006 และวิวัฒนาการแบบสะสม (layering) มากกว่าการเขียนใหม่:

- **หนึ่ง entry point, หลายเว็บไซต์**: โฟลเดอร์ core ใช้ร่วมกันหลายเว็บไซต์ผ่าน `include_path` และ config แยกต่อเว็บไซต์ (`conf.d`, `conf.local`) — โครงสร้างแบบ multi-site ที่เว็บไซต์หนึ่งชี้ไป core ชุดเดียวกันได้
- **DB เป็นแหล่งความจริงเชิงโครงสร้าง**: เมนู, url alias, config บางส่วน, role และ session อยู่ใน DB ทำให้ผู้ดูแลปรับโครงสร้างเว็บได้โดยไม่ต้องแก้ไฟล์ (แลกกับความยากในการทำ version control / code review ของ routing)
- **ทุกอย่างคือ resource ที่โหลดตามชื่อ**: `page.`, `api.`, `widget.`, `model.`, `manifest.` คือสัญญา (contract) ระหว่าง core กับโมดูล แทนที่จะเป็น router/DI container แบบ framework สมัยใหม่
- **เข้ากันได้ย้อนหลังเป็นหลัก**: resource แบบ deprecated (`r.`, `view.`, `on.`), ฟังก์ชัน page แบบเดิม, `MyDb` แบบ mysqli และ ProgressDB engine ยังอยู่ครบ ทำให้โค้ดเก่าทำงานต่อได้โดยไม่ต้อง migrate พร้อมกัน

### 2.2 จุดแข็ง

| ประเด็น | รายละเอียด |
|---|---|
| ความยืดหยุ่นของโมดูล | Resolver หลายชั้น (site → template override → core module → core) ให้เว็บไซต์ทับพฤติกรรมได้โดยไม่ fork core |
| การแยกชั้นสิทธิ์ชัดเจนในระดับหน้า | `access` (เมนู) + `verify` (model) + `rightToBuild()` (Page class) เป็นด่านที่ตรวจก่อน `build()` เสมอ |
| รองรับหลาย DB engine | แยก `DbEngineInterface` ทำให้ MariaDB/MySQL และ ProgressDB ใช้ API เดียวกัน |
| เริ่มใช้ type safety | ไฟล์ใหม่ใช้ `declare(strict_types=1)` และ typed properties (เช่น `R`, `DB`, engines) |
| กลไกป้องกันพื้นฐานมีแล้ว | Security headers (`sendSecurityHeaders()`), error handler ที่ escape และจำกัดข้อมูลตามสิทธิ์, session ใน DB, cookie flags ของ user cookie, rate limit, ban list, counter/log |
| ประสิทธิภาพเชิงปฏิบัติ | Cache การ resolve ไฟล์และ config ต่อ request, static file serving สำหรับ js/css, `SQL_CALC_FOUND_ROWS` สำหรับ pagination |

### 2.3 จุดอ่อนเชิงออกแบบ

| ประเด็น | ผลกระทบ |
|---|---|
| **God files**: [class.core.controller.php](./lib/class.core.controller.php) ~2,100 บรรทัด, [class.core.function.php](./lib/class.core.function.php) ~1,470 บรรทัด, [class.mydb.php](./lib/class.mydb.php) ~1,550 บรรทัด, [func.markdown.php](./lib/func.markdown.php) ~1,750 บรรทัด | แก้ไขยาก, regression ง่าย, onboarding ยาก |
| **Global state เป็นหลัก**: `cfg()` (static array), `$R`/`R()`, `$GLOBALS`, ฟังก์ชัน global หลายร้อยตัว | ทดสอบยาก, พึ่งลำดับการโหลดไฟล์, เสี่ยง state ค้างข้าม request ในโหมด worker (FrankenPHP) |
| **Routing อยู่ใน DB + resolver เดาไฟล์** | ไม่เห็นภาพรวม route จากโค้ด, debug ต้องไล่หลายชั้น, เปลี่ยนเมนูใน DB อาจทำให้เกิด 404/หน้าเปล่าโดยไม่มี error ชัดเจน |
| **สองระบบซ้อนทับกัน**: Page class (`build()`/`\Scaffold`) กับฟังก์ชันเดิม `xxx($self)`; `DB` (PDO) กับ `MyDb` (mysqli); `model.` กับ `r.` | ผู้พัฒนาต้องรู้ว่าต้องใช้แบบไหน, พฤติกรรมต่างกันในรายละเอียด (เช่น การ escape, การคืนค่า) |
| **Autoloader แบบเดาชื่อ class** (`sg_autoloader()` แปลงชื่อ class เป็น path แล้ว `import()`) | เปราะบางกับชื่อ class ที่ไม่ตรง convention, ซ้ำซ้อนกับ resolver หลัก |
| **ไม่มี test suite ใน core** และไม่มี dependency manager (ไลบรารีใน `external/` เป็นสำเนาติดมากับโปรเจกต์, มี jQuery ทั้ง 3.5 และ 3.7) | ตรวจ regression และช่องโหว่ของไลบรารีภายนอกได้ยาก |
| **โค้ดที่คอมเมนต์ทิ้งไว้จำนวนมาก** และฟังก์ชันชื่อซ้ำข้ามไฟล์ (เช่น `print_o`, `Arrays`) | อ่านยาก, เสี่ยงเรียกผิดตัวตามลำดับโหลด |
| **การประกอบ HTML ด้วย regex/string** (`process_widget`, `processVariable`, `message()`) | เปราะบางกับ HTML ซับซ้อน และเป็นพื้นผิว XSS (ดูข้อ 3) |

### 2.4 ทิศทางการออกแบบปัจจุบัน

จากโค้ดปัจจุบัน ทิศทางที่เห็นชัดคือการย้ายจาก "ฟังก์ชันเพจ" ไปสู่ **Page widget class** (`extends \Page`, คืน `\Scaffold`, มี `rightToBuild()`), จาก `MyDb` ไปสู่ `Softganz\DB` แบบ engine-based, และเพิ่มมาตรการความปลอดภัยแบบเป็นระบบ (security headers, error handler แบบ whitelist/escape, `coreSwitch` ปิดเป็นค่าเริ่มต้น) — เป็นการปรับปรุงแบบค่อยเป็นค่อยไปโดยไม่ทิ้งความเข้ากันได้เดิม ซึ่งเหมาะสมกับระบบที่ใช้งานจริงมายาวนาน แต่ทำให้ช่วงเปลี่ยนผ่านมีสองแบบให้ดูแลพร้อมกัน

---

## 3. วิเคราะห์ความปลอดภัย

### 3.1 ภาพรวมระดับความเสี่ยง

| ระดับ | จำนวนประเด็นหลัก | ตัวอย่าง |
|---|---|---|
| วิกฤต (Critical) | 4 | รหัสผ่านเข้ารหัสแบบย้อนกลับได้, Google sign-in ใช้ secret เริ่มต้น, `eval` จากสตริง, ช่องทาง raw SQL ใน DB layer |
| สูง (High) | 6 | ไม่มี CSRF token, `unserialize()` จาก DB/cache, JWT ตรวจลายเซ็นไม่เข้มงวด, session cookie ไม่ได้ตั้งค่าชัดเจน, อัปโหลดไฟล์ตรวจด้วย mime จาก client, rate limit เก็บใน session |
| กลาง (Medium) | 7 | XSS จากการประกอบ HTML, Host header / forwarded proto ที่เชื่อถือโดยไม่มีเงื่อนไข, open redirect ผ่าน config, ข้อมูล debug บางจุดไม่ต้อง login, สุ่มค่าด้วย `rand()`/`md5()`, ไม่มี lockout หลัง login ผิด, `sql_mode=""` |
| ต่ำ (Low) | 5 | ไลบรารี JS เก่า/ซ้ำ, CSP เป็น Report-Only, เปิดเผยเวอร์ชันในหน้า error ฝั่ง debug, `error_reporting(E_ALL)` ตอนเริ่ม, ไฟล์ `.git` ในพื้นที่ core |

### 3.2 ระดับวิกฤต

**C1. รหัสผ่านถูกเก็บแบบเข้ารหัสย้อนกลับได้ ไม่ใช่ hash**
`UserModel::create()` และ `updatePassword()` ใน [model.user.php](./model/model.user.php) เก็บรหัสผ่านด้วย `sg_encrypt()` จาก [lib.sg.php](./lib/lib.sg.php) ซึ่งเป็นการ XOR กับสตริงจาก `md5(rand(0,32000))` ซ้อนกับการ XOR ด้วย `md5($key)` ใน `_crypt_key_ed()` ([lib.function.php](./lib/lib.function.php)) และตอน login ใช้ `sg_decrypt()` แล้วเทียบด้วย `!=` ใน `signInProcess()` ([model.user.php](./model/model.user.php))
→ ฐานข้อมูลรั่ว + รู้ `cfg('encrypt_key')` (อยู่ในไฟล์ config) = ถอดรหัสผ่านทุกคนได้ทันที และคีย์สุ่มจาก `rand()` เดาได้ง่าย

**C2. Google Sign-In ตรวจ JWT ด้วย secret เริ่มต้น `'secret'` และ secret ของระบบมีค่าเริ่มต้นที่รู้กัน**
ใน `checkLogin()` ([model.user.php](./model/model.user.php)) สาขา Google เรียก `Jwt::isValid($credential)` โดยไม่ส่ง secret ทำให้ใช้ค่าเริ่มต้น `'secret'` จาก class `Jwt` ใน [class.common.php](./lib/class.common.php) และเชื่อ claim `email` ใน payload นอกจากนี้ secret หลักของระบบก็มีค่าเริ่มต้นที่เดาได้จากไฟล์ที่มากับ core: `loginToken.jwtSecret = "Enter Secret Here"` ใน [conf.core.json](./assets/conf/conf.core.json) และ `encrypt_key = '# place your key for password encryption here!!!.'` ใน [conf.default.php](./assets/conf/conf.default.php) — ถ้าผู้ดูแลลืมเปลี่ยนค่าเหล่านี้ ผู้โจมตีจะปลอม JWT login ของผู้ใช้ใดก็ได้ และถอดรหัสผ่านที่เก็บแบบย้อนกลับได้ (C1) ได้ทันที
→ ผู้โจมตีสร้าง JWT ใด ๆ ที่เซ็นด้วยสตริง `secret` ใส่ email ของผู้ใช้รายใดก็ได้ แล้วเข้าสู่ระบบแทนได้ (ถ้าเปิดใช้ Google sign-in) และความเสี่ยงเดียวกันเกิดกับ login token ปกติถ้าไม่เปลี่ยน secret เริ่มต้น

**C3. มี `eval()` จากสตริงใน core**
`eval_php()` และ `do_php()` ใน [lib.function.php](./lib/lib.function.php) และ `SG::eval_php()` ใน [class.sg.php](./lib/class.sg.php) ทำ `eval('?>'.$str)`
→ ถ้ามีเส้นทางใดที่ข้อมูลผู้ใช้/เนื้อหาไปถึงฟังก์ชันเหล่านี้ จะกลายเป็น Remote Code Execution ทันที แม้ปัจจุบันอาจถูกเรียกเฉพาะจากโค้ดภายใน ก็ถือเป็นพื้นผิวเสี่ยงสูงสุดที่ควรตัดออกหรือกั้นสิทธิ์เข้มงวด

**C4. DB layer มีช่องทางแทรก SQL โดยออกแบบ**
ใน `setEachVariable()` ของ [class.db.engine.mariadb.php](./lib/class.db.engine.mariadb.php) มีรูปแบบพิเศษที่ตั้งใจให้แทรกค่าแบบไม่ quote: คีย์แบบ `$name$` (raw ทั้งก้อน), `::name::` (ตัดเครื่องหมาย quote ออก), คีย์ขึ้นต้น `$` (quote เอง), และค่าที่ขึ้นต้น `func.` (ตัด prefix แล้วใช้ตรง ๆ) นอกจากนี้ `%WHERE%` รับเงื่อนไขเป็นสตริง SQL ดิบจากผู้เรียก และตัวแปรถูก `PDO::quote()` แล้วแทรกด้วย `preg_replace` แทนการ bind จริง
→ ถ้านักพัฒนาส่งข้อมูลผู้ใช้ผ่านรูปแบบเหล่านี้ (หรือต่อสตริงเข้า `%WHERE%`) จะเกิด SQL Injection ทันที; ความปลอดภัยขึ้นกับวินัยของผู้เขียนโค้ดทุกจุด ไม่ใช่ตัว framework

### 3.3 ระดับสูง

**H1. ไม่มี CSRF token ใน core**
จากการค้นหา ไม่พบกลไกสร้าง/ตรวจ CSRF token สำหรับฟอร์มหรือ API ที่ใช้ cookie/session เลย การป้องกันอาศัยเพียง `SameSite=Lax` ของ user cookie เท่านั้น (และ PHP session cookie ไม่ได้ตั้งค่าในโค้ด — ดู H3)
→ คำขอ POST ข้ามเว็บ (login CSRF, เปลี่ยนข้อมูล, เรียก API ที่มีผลข้างเคียง) อาจสำเร็จเมื่อเหยื่อล็อกอินอยู่

**H2. `unserialize()` บนข้อมูลจาก DB/cache**
`cfg_db()` ใน [class.core.function.php](./lib/class.core.function.php) ทำ `unserialize()` กับค่าจากตาราง variable, `Cache::get()` ใน [class.common.php](./lib/class.common.php) ทำ `unserialize()` เมื่อข้อมูลไม่ใช่ JSON และ `SG\json_decode()` ใน [lib.base.php](./lib/lib.base.php) ก็มี fallback เป็น `unserialize()`
→ ถ้าผู้โจมตีเขียนข้อมูลลงตารางเหล่านั้นได้ (เช่น ผ่าน SQLi หรือช่องทางอื่น) จะได้ PHP Object Injection ต่อยอดไปสู่ RCE

**H3. Session cookie ไม่ได้กำหนดค่าความปลอดภัยในโค้ด**
init เรียก `session_start()` ใน [class.core.init.php](./lib/class.core.init.php) โดยไม่ได้ตั้ง `session.cookie_*` (`httponly`, `secure`, `samesite`) ไว้ก่อน ค่าจริงขึ้นกับ `php.ini` ของเซิร์ฟเวอร์ และไม่พบ `session_regenerate_id()` หลัง login ใน `signInProcess()`
→ เสี่ยง session fixation และ cookie ถูกขโมยผ่าน XSS/HTTP ตามการตั้งค่าเซิร์ฟเวอร์

**H4. การตรวจ JWT ไม่เข้มงวด**
`Jwt::isValid()` ใน [class.common.php](./lib/class.common.php) เทียบลายเซ็นด้วย `===` (ไม่ใช่ `hash_equals()`), ไม่ตรวจ `alg` ใน header, ไม่ตรวจจำนวนส่วนของ token และอ่าน `exp` โดยไม่เช็กว่ามีอยู่จริง; ค่า secret เริ่มต้นคือ `'secret'` ทั้งฝั่งสร้างและตรวจ
→ ปลอม token ง่ายขึ้น, เสี่ยง timing attack และ error ที่รั่วข้อมูล

**H5. การอัปโหลดไฟล์ตรวจด้วยข้อมูลจาก client**
`classFile` ใน [class.common.php](./lib/class.common.php) ตรวจรูปแบบจาก `$upload->type` (mime ที่ client ส่งมา) เป็นหลัก และโครงสร้างเว็บไซต์วางโฟลเดอร์อัปโหลดไว้ใต้ webroot ตาม [README.md](./README.md)
→ อัปโหลดไฟล์อันตราย (เช่น ไฟล์ที่ตีความได้ว่าเป็นสคริปต์) ได้ถ้าเซิร์ฟเวอร์ตั้งค่าไม่เข้มงวด

**H6. Rate limit เก็บใน session ของผู้ใช้เอง**
`rateLimit()` ใน [class.core.function.php](./lib/class.core.function.php) เก็บตัวนับไว้ใน `$_SESSION` แยกตาม IP
→ ผู้โจมตีที่ไม่ส่ง cookie จะได้ session ใหม่ทุกครั้งและนับใหม่ตลอด กลไกนี้จึงกันการยิงคำขอแบบไม่ระบุตัวตนไม่ได้จริง และยังอาจบล็อกผู้ใช้จริงที่อยู่หลัง NAT เดียวกัน

### 3.4 ระดับกลาง

- **M1. XSS จากการประกอบ HTML**: `message()` ใน [class.core.function.php](./lib/class.core.function.php) ใส่ `$description` ลง HTML โดยไม่ escape, `loadWidget()` ใส่ `data-header-url` ลง `href` โดยตรง และ `processVariable()` แทนค่า `{url:…}`/`{$var}` ลงเนื้อหา — ถ้าเนื้อหามาจากผู้ใช้โดยไม่ผ่านการกรอง จะเกิด stored/reflected XSS ได้ (ปัจจุบัน CSP เป็น Report-Only และอนุญาต `'unsafe-inline' 'unsafe-eval'` จึงช่วยไม่ได้ — ดู [core.php](./core.php) `sendSecurityHeaders()`)
- **M2. เชื่อถือ header จากผู้ใช้โดยไม่มีเงื่อนไข**: domain มาจาก `HTTP_HOST`/`SERVER_NAME` และ protocol มาจาก `HTTP_X_FORWARDED_PROTO` ใน [class.core.init.php](./lib/class.core.init.php) → เสี่ยง host header poisoning (เช่น ลิงก์รีเซ็ตรหัสผ่าน) ถ้ามีฟีเจอร์ที่ใช้ domain สร้าง URL
- **M3. ผู้ใช้ควบคุมโฟลเดอร์ config และ theme ผ่าน URL**: `R('configFolder')` รับจาก `$_GET['setting:conf']` และ theme มาจากรูปแบบ `(theme)/module/path` ใน [class.core.init.php](./lib/class.core.init.php) → ต้องตรวจว่าไม่มี `../` หลุดไปอ่าน config นอกโฟลเดอร์ที่กำหนดได้ และไม่ควรเปิดใช้บน production
- **M4. ข้อมูล debug เปิดโดยไม่ต้อง login บางจุด**: `?setting:` ใน [class.core.init.php](./lib/class.core.init.php) พิมพ์ค่า setting/options/appAgent แล้ว `die()` ก่อนการตรวจ login → เปิดเผยข้อมูลภายในระดับต่ำถึงกลาง
- **M5. สุ่มค่าด้วยตัวสุ่มที่ไม่ปลอดภัย**: `sg_rand_password()` ใช้ `rand()`/`srand(microtime)`, `sg_generate_token()` ใช้ `md5(str_shuffle(...))` ใน [lib.sg.php](./lib/lib.sg.php), รหัสยืนยันผู้ใช้ใช้ `md5(uniqid(rand()))` ใน [model.user.php](./model/model.user.php) → token/รหัสเดาได้ง่ายกว่าที่ควร
- **M6. ไม่มีกลไก lockout/delay หลัง login ผิด**: `signInProcess()` เพิ่มตัวนับ `tries` และบันทึก log แต่ไม่พบการหน่วงเวลา, ล็อกบัญชีชั่วคราว หรือ captcha → เสี่ยง brute force / credential stuffing (ข้อความตอบกลับยังแยกแยะ "ไม่มีผู้ใช้/ถูกปิด" กับ "รหัสผ่านผิด" ได้บางส่วน ทำให้ enumerate ผู้ใช้ได้)
- **M7. ปิด SQL strict mode**: engine ทำ `SET @@SESSION.sql_mode = ""` ใน [class.db.engine.mariadb.php](./lib/class.db.engine.mariadb.php) → ค่าผิดรูปแบบถูกตัด/แปลงเงียบ ๆ แทนที่จะ error ทำให้บั๊กข้อมูลและพฤติกรรมคาดเดายาก

### 3.5 ระดับต่ำ

- **L1. ไลบรารีฝั่ง client เก่าและซ้ำ**: มี jQuery 3.5 และ 3.7 ใน [js/](./js) พร้อมโฟลเดอร์ `deprecated/`/`old/` และไลบรารีใน `external/` เป็นสำเนาติดโปรเจกต์โดยไม่มี lockfile → ตรวจช่องโหว่ย้อนหลังและอัปเดตได้ยาก
- **L2. CSP ยังเป็น Report-Only** และอนุญาต inline script/eval — เป็นมาตรการเฝ้าดู ไม่ใช่ป้องกัน (ระบุไว้ในโค้ดเองว่าเปิด enforce หลัง audit)
- **L3. เปิดเผยเวอร์ชัน**: หน้า error ฝั่ง debug แสดง `@PHP Version …` และ header เริ่มต้นของ [core.php](./core.php) ตั้ง `error_reporting(E_ALL)` ก่อนถูกปรับตาม config ในภายหลัง
- **L4. `coreSwitch()` ที่ปิดอยู่**: ถ้าเปิด `_CORE_SWITCH_ENABLED` ค่า `?core=`/cookie จะถูกนำไปต่อเป็น path ใต้ `/Users/httpdocs/cms/` และตั้งเป็น `include_path` โดยไม่มี allowlist หรือการเซ็นชื่อ ([core.php](./core.php)) — ปัจจุบันปิดเป็นค่าเริ่มต้นจึงเหลือความเสี่ยงเฉพาะกรณีเปิดใช้ผิดที่
- **L5. พื้นที่ deploy**: โฟลเดอร์ core เป็น git repository — ถ้าตั้ง document root ผิดพลาด ไฟล์ `.git` และไฟล์ config แบบ `.json` ในโฟลเดอร์เว็บไซต์อาจถูกดาวน์โหลดตรงได้

### 3.6 มาตรการที่มีอยู่แล้ว (ควรคงไว้)

- `sendSecurityHeaders()` ใน [core.php](./core.php): `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy` (ปิด camera/microphone/geolocation), `X-Frame-Options: SAMEORIGIN` สำหรับ HTML, HSTS เมื่อเป็น HTTPS
- `showError()` จำกัด template ด้วย whitelist และ escape ค่าจาก request; ข้อมูล debug แสดงเฉพาะสิทธิ์ `access debugging program` หรือ `uid == 1`
- `coreSwitch` ปิดเป็นค่าเริ่มต้น, user cookie ตั้ง `secure`/`httponly`/`samesite=Lax`, session เก็บใน DB และเขียนด้วย prepared statement
- PDO ตั้ง `ERRMODE_EXCEPTION` และใช้ `PDO::quote()` เป็นค่าเริ่มต้นของตัวแปร, มี `banRequest`, rate limit, log การ login/การเข้าถึงที่ถูกปฏิเสธ

---

## 4. แนวทางการปรับปรุงแก้ไข

### 4.1 เร่งด่วน (P0) — ปิดช่องโหว่วิกฤต/สูง

| # | งาน | วิธีทำ | จุดที่แก้ |
|---|---|---|---|
| P0-1 | เปลี่ยนการเก็บรหัสผ่านเป็น hash | ใช้ `password_hash()`/`password_verify()` (PASSWORD_DEFAULT) แบบ dual-verify: ตรวจ hash ใหม่ก่อน, ถ้าเป็นค่าเก่าให้ถอดด้วยวิธีเดิมครั้งเดียวแล้ว rehash ทันที; เปลี่ยนการเทียบเป็น `hash_equals()` ในช่วงเปลี่ยนผ่าน | [model.user.php](./model/model.user.php), [lib.sg.php](./lib/lib.sg.php) |
| P0-2 | แก้ Google Sign-In และ secret เริ่มต้น | ลบ secret เริ่มต้น `'secret'` ออกจาก `Jwt::generate/isValid` (บังคับส่ง secret), ตรวจ Google credential ด้วยคีย์สาธารณะของ Google + ตรวจ `aud`/`iss`/`exp` หรือใช้ tokeninfo endpoint; ระหว่างรอ ให้ปิดสาขา Google; เปลี่ยนค่าเริ่มต้นใน `conf.core.json`/`conf.default.php` เป็นค่าว่างและบังคับให้ตั้งค่าจริงผ่าน ENV/config ของเว็บไซต์ พร้อมเตือนเมื่อยังเป็นค่าเริ่มต้น | [class.common.php](./lib/class.common.php), [model.user.php](./model/model.user.php), [conf.core.json](./assets/conf/conf.core.json), [conf.default.php](./assets/conf/conf.default.php) |
| P0-3 | กำจัด `eval` จากสตริง | ลบ `eval_php()`/`do_php()`/`SG::eval_php()` หรือกั้นด้วยสิทธิ์ admin + ลง log ทุกครั้ง และห้ามข้อมูลผู้ใช้เข้าถึงเด็ดขาด | [lib.function.php](./lib/lib.function.php), [class.sg.php](./lib/class.sg.php) |
| P0-4 | ทำให้ DB layer เป็น prepared statement จริง | เปลี่ยนการแทนตัวแปร `:key` เป็น `bindValue()`; ยกเลิก/กั้นรูปแบบ raw (`$k$`, `::k::`, `func.`) ด้วย allowlist ของ identifier (ชื่อตาราง/คอลัมน์) ที่ตรวจด้วย regex เข้มงวด; ปิด `multipleQuery` เป็นค่าเริ่มต้นและ audit ทุกจุดที่เปิด | [class.db.engine.mariadb.php](./lib/class.db.engine.mariadb.php), [class.db.engine.progress.php](./lib/class.db.engine.progress.php) |
| P0-5 | เพิ่ม CSRF protection | สร้าง token ต่อ session (ใช้ `random_bytes`) ตรวจในทุก POST ที่ใช้ cookie auth รวมถึง API; ยกเว้นเฉพาะ Bearer token ที่ไม่มี cookie | [class.core.init.php](./lib/class.core.init.php), [class.core.function.php](./lib/class.core.function.php) |
| P0-6 | ตั้งค่า session cookie ให้ชัด | ตั้ง `session.cookie_secure/httponly/samesite` และ `session.use_strict_mode=1` ก่อน `session_start()`; เรียก `session_regenerate_id(true)` หลัง login สำเร็จ | [class.core.init.php](./lib/class.core.init.php), [model.user.php](./model/model.user.php) |
| P0-7 | เลิกใช้ `unserialize()` กับข้อมูลจาก DB/cache | เปลี่ยน format เป็น JSON ทั้งหมด (มี migration อ่านค่าเก่าแบบครั้งเดียวแล้วเขียนทับ), ลบ fallback `unserialize` ใน `SG\json_decode()` | [class.core.function.php](./lib/class.core.function.php), [class.common.php](./lib/class.common.php), [lib.base.php](./lib/lib.base.php) |
| P0-8 | ล็อกโฟลเดอร์ config/theme จาก URL | รับ `setting:conf` และ `(theme)` เฉพาะค่าที่อยู่ใน allowlist และไม่มี `../`; ปิดบน production | [class.core.init.php](./lib/class.core.init.php) |
| P0-9 | ตัด `coreSwitch` ออกจาก production | ลบฟีเจอร์หรือเปลี่ยนเป็น allowlist ของโฟลเดอร์ที่ลงทะเบียนไว้ + ต้องมีสิทธิ์ admin; ห้ามรับ path จาก cookie/GET ตรง ๆ | [core.php](./core.php) |

### 4.2 ระยะกลาง (P1) — ลดพื้นผิวเสี่ยงและเพิ่มความน่าเชื่อถือ

| # | งาน | รายละเอียด |
|---|---|---|
| P1-1 | ย้าย rate limit ออกจาก session | เก็บตัวนับใน DB/cache แยกตาม IP + บัญชีผู้ใช้, เพิ่ม delay/lockout ชั่วคราวหลัง login ผิดซ้ำ และตอบข้อความรวม ("ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง") เพื่อกัน user enumeration |
| P1-2 | เปลี่ยนตัวสุ่มทั้งหมดเป็น CSPRNG | `random_bytes()`/`random_int()` สำหรับ token, รหัสยืนยัน, รหัสผ่านชั่วคราว แทน `rand()`/`md5(uniqid())` |
| P1-3 | ทำให้ JWT ถูกต้องตามมาตรฐาน | ใช้ `hash_equals()`, ตรวจ `alg` whitelist, ตรวจโครงสร้าง token และ `exp`/`nbf` อย่างปลอดภัย, บังคับ secret ยาวจาก config/ENV |
| P1-4 | เข้มงวดการอัปโหลดไฟล์ | ตรวจด้วย `finfo` ฝั่งเซิร์ฟเวอร์ + allowlist นามสกุล, สุ่มชื่อไฟล์, เก็บนอก webroot หรือบล็อกการ execute ในโฟลเดอร์อัปโหลด (`php_admin_flag`/`.htaccess` เทียบเท่า), จำกัดขนาด |
| P1-5 | ปิดจุดเปิดเผยข้อมูล debug | ต้องมีสิทธิ์ `access debugging program` สำหรับ `?setting:` และ debug ทุกชนิด แม้ใน local; ตั้ง `display_errors=Off` ใน production ที่ระดับเซิร์ฟเวอร์ |
| P1-6 | เปิด SQL strict mode | เลิก `sql_mode=""` หลังแก้ข้อมูลที่พึ่งพฤติกรรมเดิม; เพิ่มการตรวจชนิดข้อมูลก่อน insert |
| P1-7 | เชื่อถือ header อย่างมีเงื่อนไข | รับ `X-Forwarded-Proto`/`Host` เฉพาะเมื่ออยู่หลัง proxy ที่กำหนด และใช้ allowlist ของ domain |
| P1-8 | Escape ผลลัพธ์เป็นค่าเริ่มต้น | ปรับ `message()`, `loadWidget()` header, `processVariable()` ให้ escape ค่าจากผู้ใช้เสมอ และตรวจ `href` ด้วย allowlist scheme (`http`, `https`, `/`) |
| P1-9 | ตั้งค่าเว็บเซิร์ฟเวอร์ | บล็อกการเข้าถึงตรงไฟล์ `conf.*.json`, `.git`, โฟลเดอร์ `conf.local` และไฟล์ใน `core/` ที่ไม่ควรเสิร์ฟ; ตรวจว่า `index.php` เป็นไฟล์เดียวที่ execute ได้จาก webroot |

### 4.3 ระยะยาว (P2) — ปรับปรุงเชิงโครงสร้าง

| # | งาน | รายละเอียด |
|---|---|---|
| P2-1 | รวม DB layer เหลือชั้นเดียว | ย้ายผู้ใช้ `MyDb` ไป `Softganz\DB` แล้วลบ `class.mydb.php` ออกจาก init; คง engine interface ไว้ |
| P2-2 | ยุบ resource แบบ deprecated | เลิก `r.`/`view.`/`on.` หลัง migrate โมดูลที่ยังใช้ ให้เหลือ `page.`/`api.`/`widget.`/`model.` |
| P2-3 | แยก God files | แตก controller เป็น Router / MenuResolver / ResourceLoader / TemplateRenderer; แยกฟังก์ชันใน `class.core.function.php` เป็นกลุ่ม (auth, url, api, message) |
| P2-4 | เพิ่ม test และ CI | PHPUnit สำหรับ auth, DB engine (integration กับ MariaDB ทดสอบ), resolver, `user_access`; รัน `php -l` + PHPStan/Psalm ใน CI ทุกครั้งที่แก้ core |
| P2-5 | จัดการ dependency ให้เป็นระบบ | ย้าย `external/` (PHPMailer, Parsedown ฯลฯ) ไป Composer พร้อม lockfile; เหลือ jQuery เวอร์ชันเดียวและลบโฟลเดอร์ deprecated |
| P2-6 | เปิดใช้ CSP แบบ enforce | หลังย้าย inline script ไปไฟล์ภายนอก/ใช้ nonce แล้ว เปลี่ยน `Content-Security-Policy-Report-Only` เป็น enforce และตัด `'unsafe-eval'` ออก |

---

## 5. แนวทางการพัฒนาต่อในอนาคต

### 5.1 รองรับ FrankenPHP worker อย่างถูกต้อง

[core.php](./core.php) มีทางออกสำหรับ FrankenPHP อยู่แล้ว แต่ static state หลายจุด (`cfg()` static array, `$loadFiles`/`$resolvedClass`/`$loadCfg` ใน resolver, static roles ใน `user_access()`, static ใน `Session`/`Cache`) จะค้างข้าม request ในโหมด worker และอาจรั่วข้อมูลผู้ใช้ข้ามคำขอ
→ ต้องออกแบบ "request reset" ที่ล้าง state เหล่านี้ทุกคำขอ หรือเลิกใช้ static แล้วเก็บ state ใน object `$R` ที่สร้างใหม่ต่อ request; ทดสอบด้วย worker จริงก่อนเปิดใช้

### 5.2 ยกระดับสถาปัตยกรรมโดยไม่ทิ้งของเดิม

1. **Router ที่ประกาศได้**: เพิ่มชั้น route แบบ explicit (อ่านจากไฟล์หรือสร้างจากเมนู DB อัตโนมัติ) ครอบ resolver เดิม เพื่อให้เห็นภาพรวมและทำ middleware (auth, CSRF, rate limit) เป็นจุดเดียว
2. **Typed config**: พัฒนา class `Cfg` ที่มีอยู่แล้วใน [class.common.php](./lib/class.common.php) ให้เป็น config object ที่มี schema/validation แทน static array ที่แก้ค่าได้อิสระทุกจุด
3. **มาตรฐาน Page/Scaffold ให้ครบ**: กำหนดให้หน้าใหม่ทั้งหมดเป็น Page class คืน `\Scaffold` พร้อม `rightToBuild()` และเลิกฟังก์ชันเพจแบบเดิมใน core modules ก่อน แล้วจึงไล่โมดูลอื่น
4. **Template แบบ escape อัตโนมัติ**: พิจารณาแยกการแสดงผลออกจาก PHP template (`tpl.*.php`) ไปสู่เอนจินที่มี auto-escaping หรืออย่างน้อยมี helper บังคับใช้ทุกจุด

### 5.3 คุณภาพและความน่าเชื่อถือ

- เพิ่ม **observability**: log แบบมีโครงสร้าง (JSON) แยกตาม request id, เมตริกเวลาโหลดหน้า/DB query (มี `Timer` และตัวนับ query อยู่แล้ว ต่อยอดได้), แจ้งเตือนเมื่อ error handler ทำงาน
- เพิ่ม **health check / maintenance mode** ที่เป็นทางการแทนการเช็ก `cfg('web.status')` กระจัดกระจาย
- ทำ **migration ของ DB schema** ให้เป็นไฟล์เวอร์ชัน (ปัจจุบันมีโฟลเดอร์ `upgrade/` และ `core.version.install` — ต่อยอดเป็นระบบ migration ที่รันซ้ำได้และบันทึกประวัติ)
- จัดทำ **เอกสารสำหรับนักพัฒนาโมดูล**: สัญญาของ `manifest.*.php`, รูปแบบไฟล์ `page.`/`api.`/`widget.`, ข้อห้ามด้านความปลอดภัย (ห้ามต่อสตริง SQL, ห้ามใช้รูปแบบ raw ของ DB layer)

### 5.4 ประสิทธิภาพ

- ลดงานต่อ request: resolver ลองหลาย path ด้วย `is_dir`/`file_exists` ทุกครั้งที่เจอ resource ใหม่ — สร้าง **manifest/cache ของไฟล์ resource** ที่สร้างตอน deploy (หรือ cache ในไฟล์) แทนการค้นหาแบบไล่โฟลเดอร์
- พิจารณา cache หน้า/ผลลัพธ์บางส่วน (ปัจจุบันมี `Cache` ระดับ DB และ counter ต่อ request) และย้าย session/cache ที่ร้อนไป Redis เมื่อโหลดสูง
- ตรวจการใช้ `get_declared_classes()` diff ใน resolver ซึ่งมีต้นทุนสูงเมื่อมี class จำนวนมาก

### 5.5 ทิศทางผลิตภัณฑ์

- **API ให้เป็นทางการ**: `apiSuccess`/`apiError` มีโครงสร้างแล้ว — เพิ่ม versioning, OpenAPI spec และ contract test ให้ client ภายนอกพึ่งพาได้
- **Realtime**: โครงสร้างปัจจุบันเป็น request/response แบบคลาสสิกทั้งหมด การทำ realtime (WebSocket/SSE) ควรเป็นบริการแยกที่สื่อสารกับ core ผ่าน API/คิว แทนการฝังใน request cycle
- **Multi-site ที่ปลอดภัย**: จุดแข็งเดิมของ `include_path` หลายโฟลเดอร์ควรคงไว้ แต่เปลี่ยนการเลือก core/config เป็นการลงทะเบียนเว็บไซต์ (allowlist) แทนการรับค่าจาก URL/cookie

---

## 6. บทสรุป

Seti 4.00 เป็น framework/CMS แบบ module-centric ที่เติบโตจากระบบใช้งานจริงมายาวนาน จุดแข็งคือความยืดหยุ่นสูง (resolver หลายชั้น, เมนูและ config ใน DB, ทับไฟล์ core ได้โดยไม่ fork, รองรับหลาย DB engine และหลายเว็บไซต์บน core ชุดเดียว) และมีมาตรการพื้นฐานที่ทันสมัยเพิ่มขึ้นเรื่อย ๆ (security headers, error handler แบบ whitelist/escape, session ใน DB, cookie flags, การตรวจสิทธิ์ 3 ชั้นก่อนแสดงหน้า)

จุดอ่อนหลักไม่ใช่สถาปัตยกรรมโดยรวม แต่คือ **หนี้ทางเทคนิคด้านความปลอดภัยที่สะสมจากยุคก่อนหน้า**: รหัสผ่านเข้ารหัสแบบย้อนกลับได้, JWT ที่มี secret เริ่มต้นและ Google sign-in ที่เชื่อ payload โดยไม่ตรวจลายเซ็นจริง, `eval` จากสตริง, ช่องทาง raw SQL ใน DB layer, `unserialize()` จาก DB/cache, การไม่มี CSRF token และ session cookie ที่ไม่ได้ตั้งค่าชัดเจนในโค้ด ประเด็นเหล่านี้ส่วนใหญ่ปิดได้ด้วยการแก้ไขเฉพาะจุด (P0 ในข้อ 4.1) โดยไม่ต้องเขียน framework ใหม่

ลำดับการดำเนินการที่แนะนำ:

1. **ปิดช่องวิกฤตก่อน** — รหัสผ่านแบบ hash, แก้ Google/JWT, ตัด `eval`, ทำ DB layer ให้ bind จริงและเลิก raw pattern, เพิ่ม CSRF และตั้งค่า session cookie
2. **ลดพื้นผิวเสี่ยงระยะกลาง** — rate limit/lockout ที่ใช้ได้จริง, CSPRNG, อัปโหลดไฟล์ที่เข้มงวด, ปิด debug ที่ไม่ต้อง login, เปิด CSP แบบ enforce
3. **ปรับโครงสร้างระยะยาว** — รวม DB layer เหลือชั้นเดียว, ยุบ resource deprecated, แยก God files, เพิ่ม test/CI และจัดการ dependency ด้วย Composer
4. **เตรียมอนาคต** — ทำให้รองรับ FrankenPHP worker ได้ถูกต้อง (ล้าง static state ต่อ request), เพิ่ม router/middleware ที่เป็นจุดเดียว และ observability

หากทำตามลำดับนี้ Seti จะคงข้อดีด้านความยืดหยุ่นและความเข้ากันได้ย้อนหลังไว้ได้ ขณะเดียวกันลดความเสี่ยงสูงสุดลงอย่างเป็นรูปธรรม และมีฐานที่มั่นคงพอสำหรับการพัฒนาต่อในระยะยาว

---

## 7. ภาคผนวก ก: สารบัญไฟล์ทั้ง core (ไล่ทีละโฟลเดอร์)

> สถิติรวม: PHP 436 ไฟล์ / 87,354 บรรทัด · `lib` 20 ไฟล์ (15,434 บรรทัด) · `model` 26 ไฟล์ (7,168) · `view` 9 ไฟล์ (704) · `widget` 33 ไฟล์ (11,282) · `modules` (core modules) 268 ไฟล์ (34,512) · `assets` 3 ไฟล์ PHP (910) · `upgrade` 6 ไฟล์ (436) · `interface` 1 ไฟล์ (33) · JS/CSS รวม ~31,871 บรรทัด

### 7.1 รากโฟลเดอร์ core

| ไฟล์ | บทบาท |
|---|---|
| [core.php](./core.php) (936 บรรทัด, v71) | Bootstrap หลัก: constants, `coreSwitch()`, `requestString()`, `loadJS()`, `sg_autoloader()`, `cfg()`, `sendSecurityHeaders()`/`sendHeader()`, `showError()`, `sgErrorHandler()`/`sgShutdown()`/`sgSendLog()` |
| [README.md](./README.md) | โครงสร้างโฟลเดอร์และตัวอย่าง `index.php` ของเว็บไซต์ |
| [analysys.md](./analysys.md) | เอกสารวิเคราะห์ฉบับนี้ |
| `.progress.md` | บันทึกงาน security hardening ของ `core.php` (core switch, loadJS traversal fix, security headers, 404 template) — เป็นหลักฐานว่างาน hardening กำลังดำเนินอยู่และทำอะไรไปแล้ว |
| `.gitignore`, `.gitattributes` | ตั้งค่า git ของ repo `softganz/seti4` |

### 7.2 `lib/` — แกนกลางของ framework (20 ไฟล์)

| ไฟล์ | บรรทัด | หน้าที่หลัก |
|---|---|---|
| [class.core.controller.php](./lib/class.core.controller.php) | 2,109 | `R` (resource bag), `SgCore`: `loadConfig`, `loadResourceFile` (resolver), `loadWidget`, `processMenu`, `processController`, `processVariable`, `processSetting`, `setLang`, `setPageClass` |
| [class.core.function.php](./lib/class.core.function.php) | 1,469 | ฟังก์ชัน global: `R()`, `controller()`, `import()`, `load_lib()`, `load_resource()`, `process_widget()`, `user_access()`, `menu()`, `url()`/`url_alias()`, `q()`, `post()`, `apiSuccess()`/`apiError()`, `rateLimit()`, `banRequest()`, `tr()`, `head()`, `message()`, `core_version_check()`, `event_tricker()` |
| [class.core.init.php](./lib/class.core.init.php) | 516 | Init ต่อ request: domain/protocol, สร้าง `$R`, โหลดไลบรารีชุดหลัก, config, DB (ทั้ง `DB` และ `MyDb`), session DB, `checkLogin()`, maintenance, counter, theme, `init/*.php` ของเว็บไซต์ |
| [class.db.php](./lib/class.db.php) | 458 | Facade `Softganz\DB::select/query`, `DbSelect`, `DbQuery`, `DbException`, `DataModel`/`SetDataModel`/`JsonDataModel` |
| [class.db.engine.mariadb.php](./lib/class.db.engine.mariadb.php) | 1,079 | Engine MariaDB/MySQL บน PDO: แทน `%table%`, `%WHERE%`, `:var` ด้วย `PDO::quote()` + `preg_replace`, `SET sql_mode=""` |
| [class.db.engine.progress.php](./lib/class.db.engine.progress.php) | 951 | Engine ProgressDB ผ่าน PDO ODBC: โครงสร้างคู่ขนานกับ MariaDB engine แต่ใช้ double-quoted identifiers และ SQL-92 |
| [class.mydb.php](./lib/class.mydb.php) | 1,548 | DB layer เดิมบน mysqli (`MyDb`, `MyDbResult`, `MyDbStmt`) — ยังถูกสร้างใน init และใช้ใน upgrade scripts กับโค้ดเก่าจำนวนมาก |
| [class.common.php](./lib/class.common.php) | 1,106 | `sgClass`, `Cfg`, `Timer`, `Session` (DB handler), `Arrays`, `Cache` (DB), `classFile` (อัปโหลด), `Firebase` (Realtime DB REST + OAuth2), `Jwt`, `Url`, `Request` |
| [class.sg.php](./lib/class.sg.php) | 785 | `SG`: `eval_php`, `title_encode`, `is_spam_word`, `convert_thai_date`, `UTMtoGeog`, `add_condition` ฯลฯ และ `BigData` (JSON key-value store) |
| [lib.base.php](./lib/lib.base.php) | 871 | `SG\` namespace: `json_decode`/`json_encode` แบบกำหนดเอง (รองรับ JSON ไม่เข้มงวด + fallback `unserialize`), `inlineEdit`, `qrcode`, `api()` (curl), `Arrays`, `valid`, `getFirst` |
| [lib.sg.php](./lib/lib.sg.php) | 1,035 | ฟังก์ชัน `sg_*`: วันที่ไทย, เงินบาท, `sg_encrypt`/`sg_decrypt` (XOR), `sg_rand_password`, `sg_generate_token`, `sg_strip_tags`, `sg_photo_resize`, `sg_json_decode` (มี `unserialize` fallback) |
| [lib.function.php](./lib/lib.function.php) | 793 | ฟังก์ชันเดิม: `today`, `property`, `user_menu`, `eval_php`, `do_php`, `_crypt_key_ed`, `print_o`, `para`, `cropImage` |
| [lib.define.php](./lib/lib.define.php) | 158 | ค่าคงที่ `_HTTP_*`, `_ERROR_MSG_*`, `_IS_*` (bit flags สิทธิ์), `_STATUS`, `_NL` ฯลฯ |
| [class.view.php](./lib/class.view.php) | 207 | `View`: `photo_slide` (Flash/SWF — เลิกใช้แล้ว), `inlineEdit`, `show_field`, `social` |
| [class.mail.php](./lib/class.mail.php) | 255 | `Mail`: ส่งเมลผ่าน PHPMailer (มีรหัสผ่านฝังในโค้ด), SMTP ผ่าน `mail()`, หรือ POST ไป URL ภายนอกโดยปิดการตรวจ SSL |
| [class.module.php](./lib/class.module.php) | 53 | `Module`: base class ของโมดูล (`$self` ใน page แบบฟังก์ชัน) |
| [class.poison.php](./lib/class.poison.php) | 124 | `Poison`: day-key กันสแปม (เก็บในตาราง `block_daykey`, สุ่มด้วย `mt_rand`) |
| [class.editor.php](./lib/class.editor.php) | 62 | `editor::softganz_editor()` — toolbar ของ rich-text editor แบบ BBCode เดิม |
| [func.markdown.php](./lib/func.markdown.php) | 1,753 | Parsedown เวอร์ชันฝังในโปรเจกต์ (ซ้ำกับ `external/parsedown`) |
| [func.external.php](./lib/func.external.php) | 102 | `convertDMSToDecimal()` แปลงพิกัด DMS เป็น decimal |
| `changelog.txt` | — | ประวัติเวอร์ชันตั้งแต่ 2.12 ถึง 4.00 (หยุดอัปเดตตั้งแต่ปี 2019) |

### 7.3 `interface/`

| ไฟล์ | บทบาท |
|---|---|
| [interface.db.engine.php](./interface/interface.db.engine.php) (33 บรรทัด) | `Softganz\DbEngineInterface`: สัญญาของ DB engine (`select`, `query`, `PDO`, `insertId`, `historyEnabled` ฯลฯ) — เป็นจุดแยกชั้นที่ดีที่สุดของ DB layer ปัจจุบัน |

### 7.4 `model/` — ชั้นข้อมูลระดับ core (26 ไฟล์, 7,168 บรรทัด)

| ไฟล์ | คลาส/ฟังก์ชันหลัก | หน้าที่ |
|---|---|---|
| [model.user.php](./model/model.user.php) (906) | `UserModel` | ผู้ใช้: `create`, `get`, `getUsers`, `updatePassword`, `signInProcess`, `checkLogin`, `externalSignIn`, `emailConfirm`, `deleteAccount` — จุดศูนย์กลางของ auth ทั้งระบบ |
| [model.user.valid.php](./model/model.user.valid.php) (81) | `UserValidModel` | ตรวจความถูกต้อง username/password ตาม config การสมัคร |
| [model.node.php](./model/model.node.php) (1,369) | `NodeModel` | เนื้อหา (topic/node): `get`, `items`, `create`, `delete`, คอมเมนต์, สมาชิก, album — model ที่ใหญ่ที่สุด |
| [model.basic.php](./model/model.basic.php) (789) | `BasicModel` | taxonomy/category/vocabulary, `get_topic_by_id`, `create_content_type`, `send_alert_on_new_post`, `twitter_send` |
| [model.file.php](./model/model.file.php) (803) | `FileModel` | ไฟล์แนบ: `upload` (ตรวจนามสกุล + `classFile`), `delete`, `photoProperty`/`docProperty`, `getJsonFile` (ใช้โหลด config JSON ทั่วระบบ) |
| [model.counter.php](./model/model.counter.php) (634) | `CounterModel` | ตัวนับผู้เข้าชม: `hit` (online users, day/hour log), `onlineCount`, `make` |
| [model.person.php](./model/model.person.php) (419) | `PersonModel` | ข้อมูลบุคคล: `get`, `save` |
| [model.export.php](./model/model.export.php) (263) | `ExportModel` | ส่งออกข้อมูลเป็น CSV/XLS/XLSX |
| [model.bigdata.php](./model/model.bigdata.php) (205) | `BigDataModel` | เก็บข้อมูล JSON แบบ key-value (`update`, `updateJson`, `getJson`, `items`) |
| [model.reaction.php](./model/model.reaction.php) (201) | `ReactionModel` | ปฏิกิริยา (like ฯลฯ): `get`, `items`, `add`, `user` |
| [model.format.php](./model/model.format.php) (178) | `FormatModel` | รูปแบบเลขที่เอกสาร: `nextNo`, `explodeNo`, `update` |
| [model.ban.php](./model/model.ban.php) (137) | `BanModel` | บัญชีแบน IP/host: `save`, `getBanByHost`, `deleteExpiredBan`, `copyFromConfig` |
| [model.code.php](./model/model.code.php) (128) | `ChangwatModel`, `AmpurModel` | รหัสพื้นที่ไทย (จังหวัด/อำเภอ): `items`, `getNameFromAreaCode`, `inChangwat` |
| [model.photo.php](./model/model.photo.php) (117) | `PhotoModel` | ปรับขนาดรูป: `resize` |
| [model.schema.php](./model/model.schema.php) (112) | `SchemaModel` | โครงสร้างข้อมูลแบบ schema: `get`, `addValue`, `indicator`, `bodyOnly` |
| [model.category.php](./model/model.category.php) (106) | `CategoryModel` | หมวดหมู่: `get` |
| [model.log.php](./model/model.log.php) (102) | `LogModel` | บันทึกเหตุการณ์: `save`, `history` (ใช้ทั่วระบบทั้ง login, access denied, rate limit) |
| [model.import.php](./model/model.import.php) (41) | `ImportModel` | นำเข้า XLSX ผ่าน SimpleXLSX |
| [model.markdown.php](./model/model.markdown.php) (24) | `Markdown` | แปลง Markdown เป็น HTML ผ่าน Parsedown (ไฟล์ใหม่ปี 2026) |
| [model.base.php](./model/model.base.php) (43) | `Model`, `ItemsModel` | base class ของ model |
| `r.bigdata.json.php` | `r_bigdata_json()` | resource แบบเดิม: บันทึกข้อมูล BigData เป็น JSON |
| `r.category.get.php` | `r_category_get()` | resource แบบเดิม: ดึงหมวดหมู่ (รองรับผลลัพธ์แบบ tree/group) |
| `r.excel.export.php` | `r_excel_export()` | resource แบบเดิม: ส่งออก Excel (HTML table + header ดาวน์โหลด) |
| `r.paper.membership.get.php` | `r_paper_membership_get()` | resource แบบเดิม: ตรวจสิทธิ์สมาชิกของ paper (ยังใช้ `mydb::select` แบบเดิม) |
| `r.photo.save.php` | `r_photo_save()` | resource แบบเดิม: บันทึกไฟล์รูปที่อัปโหลด |
| `r.reaction.add.php` | `r_reaction_add()` | resource แบบเดิม: เพิ่ม reaction (wrapper ของ `ReactionModel::add`) |

### 7.5 `view/` — ตัวแสดงผลระดับ core (9 ไฟล์, 704 บรรทัด)

| ไฟล์ | ฟังก์ชัน | หน้าที่ |
|---|---|---|
| [view.form.php](./view/view.form.php) (410) | `view_form()` | สร้างฟอร์ม HTML จาก object config (text/password/textarea/radio/checkbox/select/file/button) — เป็นรุ่นก่อนของ `Form` widget |
| [view.error.php](./view/view.error.php) (45) | `view_error($code)` | พจนานุกรมข้อความ error กลาง (`Access denied`, `Data not found`, …) |
| [view.watchdog.listing.php](./view/view.watchdog.listing.php) (37) | `view_watchdog_listing()` | ตารางรายการ watchdog/log พร้อมปุ่มลบ (เฉพาะ admin) |
| [view.toolbar.php](./view/view.toolbar.php) (49) | `view_toolbar()` | แถบเครื่องมือใต้หัวข้อของโมดูล (โหลด `<nav>.nav` view) |
| [view.profile.toolbar.php](./view/view.profile.toolbar.php) (28) | `view_profile_toolbar()` | แถบเครื่องมือหน้าโปรไฟล์ |
| [view.user.menu.php](./view/view.user.menu.php) (50) | `view_user_menu()` | แท็บ Sign in / Register / Request password สำหรับผู้ยังไม่ login |
| [view.signform.php](./view/view.signform.php) (21) | `view_signform()` | wrapper แบบ deprecated ที่คืน `SignForm` widget |
| [view.site.maintenance.php](./view/view.site.maintenance.php) (29) | `view_site_maintenance()` | หน้าเว็บปิดปรับปรุง (HTML 4.0 แบบตาราง) |
| [view.button.floating.php](./view/view.button.floating.php) (35) | `view_button_floating()` | ปุ่มลอยมุมขวาล่าง |

### 7.6 `widget/` — ระบบ Widget/UI (33 ไฟล์, 11,282 บรรทัด)

**แกนกลาง — [widget.systems.php](./widget/widget.systems.php) (2,695 บรรทัด)** ไฟล์เดียวที่รวมคลาสพื้นฐานทั้งหมด:

| กลุ่ม | คลาส |
|---|---|
| ฐาน | `WidgetBase` (ตั้ง property จาก args, `camelToDash`), `Children`, `Widget` (`build()` → `toString()`, `renderWidgetContainerStart/End`, `renderChildren`, `renderEachChildWidget`, `onBuild` callback) |
| โครงสร้างหน้า | `Scaffold` (`appBar`/`sideBar`/`body`/`floatingActionButton`), `AppBar`, `Page` (คืน `Scaffold` เริ่มต้น), `PageBase`, `PageApi` (dispatch ไปเมธอดตาม action + ตรวจ `rightToBuild`), `PageController` |
| เลย์เอาต์ | `Container`, `Section`, `Center`, `Column`, `Row`, `GridView`, `Stack`, `Spacer`, `Drawer`, `SideBar`, `ScrollView`, `Card`, `ListTile`, `ListItem`, `ListOrder` |
| องค์ประกอบ | `DOM`, `HtmlTemplate`, `Header`, `Nav`, `Button`, `BackButton`, `Icon`, `ExpandButton`, `StepMenu`, `TabBar`, `FloatingActionButton`, `ProfilePhoto`, `Notify`, `DebugMsg`, `Message`, `ErrorMessage` |

**Widget เฉพาะงาน:**

| ไฟล์ | คลาส/ฟังก์ชัน | หน้าที่ |
|---|---|---|
| [widget.form.php](./widget/widget.form.php) (1,964) | `Form` + static factory (`text`, `password`, `textarea`, `radio`, `checkbox`, `select`, `button`) | ฟอร์มสมัยใหม่แทน `view_form` — ใช้ทั่วทั้ง core modules |
| [widget.table.php](./widget/widget.table.php) (451) | `Table` | ตารางข้อมูล (header ซ้ำ, footer, colgroup) |
| [widget.signform.php](./widget/widget.signform.php) (407) | `SignForm`, `widget_signform()` | ฟอร์มเข้าสู่ระบบ (username/password/remember) |
| [widget.inlineedit.php](./widget/widget.inlineedit.php) (967) | `InlineEdit` | แก้ไขข้อมูลในหน้าเว็บแบบ inline |
| [widget.content.php](./widget/widget.content.php) (499) | `widget_content()` | แสดงรายการเนื้อหา — มี `eval()` จาก pattern `show-title`/`show` (ดูข้อ 8) |
| [widget.render.page.php](./widget/widget.render.page.php) (510) | `renderPageWidget` | ประกอบผลลัพธ์หน้าเว็บจาก widget tree ก่อนเข้า template |
| [widget.render.ajax.php](./widget/widget.render.ajax.php) (112) | `renderAjaxWidget` | แปลงผลลัพธ์เป็น JSON/HTML สำหรับ AJAX |
| [widget.pagenavigator.php](./widget/widget.pagenavigator.php) (270) | `PageNavigator` | ตัวแบ่งหน้า |
| [widget.menu.group.php](./widget/widget.menu.group.php) (236) | `MenuGroupWidget` | กลุ่มเมนู — มี `eval('return '.$menuItem->condition)` (ดูข้อ 8) |
| [widget.comment.render.php](./widget/widget.comment.render.php) (365) | `CommentRenderWidget` | แสดงความคิดเห็น |
| [widget.user.register.form.php](./widget/widget.user.register.form.php) (342) | `UserRegisterFormWidget` | ฟอร์มสมัครสมาชิก |
| [widget.report.php](./widget/widget.report.php) (307) | `Report` | รายงาน/ตารางสรุป |
| [widget.ui.php](./widget/widget.ui.php) (257) | `Ui` | ตัวช่วยสร้างกลุ่มลิงก์/ไอคอนแบบง่าย (ใช้ใน view หลายไฟล์) |
| [widget.album.php](./widget/widget.album.php) (169) / [widget.node.album.php](./widget/widget.node.album.php) (238) | `Album`, `NodeAlbumWidget` | แกลเลอรีรูป |
| [widget.survey.php](./widget/widget.survey.php) (174) | `Survey` | แบบสำรวจ/โหวต |
| [widget.dropbox.php](./widget/widget.dropbox.php) (153) | `Dropbox` | เมนูดรอปดาวน์ |
| [widget.toolbar.php](./widget/widget.toolbar.php) (135) | `Toolbar` | แถบเครื่องมือ |
| [widget.node.share.php](./widget/widget.node.share.php) (132) | `NodeShareWidget` | ปุ่มแชร์เนื้อหา |
| [widget.ads.php](./widget/widget.ads.php) (130) | `widget_ads()` | โฆษณา |
| [widget.module.docs.php](./widget/widget.module.docs.php) (115) | `ModuleDocsWidget` | แสดงเอกสารประกอบโมดูล |
| [widget.project.php](./widget/widget.project.php) (113) | `widget_project()` | แสดงโครงการ |
| [widget.dashboard.php](./widget/widget.dashboard.php) (93) | `DashboardWidget` | แดชบอร์ด |
| [widget.app.bar.nav.php](./widget/widget.app.bar.nav.php) (89) | `AppBarNavWidget` | เมนูใน AppBar |
| [widget.qr.code.php](./widget/widget.qr.code.php) (72) | `QrCodeWidget` | สร้าง QR Code |
| [widget.scroller.php](./widget/widget.scroller.php) (62) | `widget_scroller()` | ตัวเลื่อนเนื้อหา |
| [widget.stat.php](./widget/widget.stat.php) (56) | `widget_stat()` | สถิติ |
| [widget.label.php](./widget/widget.label.php) (43) | `widget_label()` | ป้ายข้อความ |
| [widget.statusbar.php](./widget/widget.statusbar.php) (39) | `StatusbarWidget` | แถบสถานะ |
| [widget.profile.photo.php](./widget/widget.profile.photo.php) (37) | `ProfilePhotoWidget` | รูปโปรไฟล์ |
| [widget.vdo.php](./widget/widget.vdo.php) (30) | `widget_vdo()` | วิดีโอ |
| [widget.feed.php](./widget/widget.feed.php) (20) | `widget_feed()` | ฟีดเนื้อหา |

ข้อสังเกตเชิงออกแบบของ Widget: `Widget::build()` คืนสตริง HTML โดยตรง และ `renderWidgetContainerStart()` ประกอบ attribute (`id`, `class`, `href`, `style`, `data-*`) ด้วยการต่อสตริงโดย**ไม่มีการ escape** — ความปลอดภัยจึงขึ้นกับผู้เรียกที่ต้องส่งค่าที่สะอาดแล้ว (ดูข้อ 8.4)

### 7.7 `modules/` ใน core — โมดูลระบบ (9 โมดูล, 268 ไฟล์ PHP, 34,512 บรรทัด)

> หมายเหตุ: นี่คือโฟลเดอร์ `core/modules` (โมดูลที่มากับ framework) ไม่ใช่โฟลเดอร์ `modules` ของเว็บไซต์ผู้ใช้

| โมดูล | ไฟล์ PHP | โครงสร้าง | หน้าที่ |
|---|---|---|---|
| `admin` | 92 (page 77, api 4, widget 6, view 4) | `category/`, `config/`, `content/`, `log/`, `repair/`, `site/`, `user/` | ส่วนผู้ดูแลระบบทั้งหมด: ติดตั้งเว็บ, จัดการผู้ใช้/role, ตั้งค่าเว็บ/DB/session/cookie, ดู log/cache, ซ่อมข้อมูล, อัปเกรด DB, สำรองข้อมูล (mysqldump), โอนไฟล์ FTP |
| `system` | 51 (page 50) | ไฟล์ page ตรงในโฟลเดอร์โมดูล | หน้าระบบพื้นฐาน: signin/signout (รวม Google/Firebase/PSU), สมัครสมาชิก, รีเซ็ตรหัสผ่าน, โปรไฟล์, สถิติ, watchdog, issue tracker, QR code, RSS, ค้นหา, หน้า `system/info`, `system/ip`, `system/database` |
| `paper` | 51 (page 35, api 3, widget 3, model 2, view 4) | `admin/`, `api/`, `default/`, `model/`, `r/`, `widget/` | ระบบเอกสาร/บทความหลักของ CMS: สร้าง/แก้ไข/แสดงเนื้อหา, คอมเมนต์, แท็ก, ไฟล์แนบ, โพล, และฟีเจอร์ **PHP backend ในตัวเอกสาร** (`phpBackend`/`css`/`script`/`data` ใน `topic_revisions`) |
| `calendar` | 24 (page 13, api 4, widget 3, model 2) | `api/`, `default/`, `model/`, `room/`, `widget/` | ปฏิทินและจองห้อง/รถ: สร้างกิจกรรม, จองห้องประชุม, รายงาน |
| `api` | 17 (api 15, model 1) | `api/`, `model/` | Public API: signin/signout, ข้อมูลผู้ใช้, ที่อยู่, รหัสพื้นที่, โหนด, แท็ก, photoslide, watchdog, คิวส่งเมล (`ApiModel`) |
| `my` | 14 (page 12, api 1, widget 1) | `api/`, `widget/` | พื้นที่ส่วนตัวของผู้ใช้: แก้โปรไฟล์/รหัสผ่าน/รูป, บุ๊กมาร์ก, เอกสารของฉัน, ลบบัญชี, ธีม |
| `code` | 8 (page 7) | `default/` | ข้อมูลรหัสอ้างอิง: จังหวัด/อำเภอ/ตำบล/หมู่บ้าน และระยะทาง |
| `forum` | 6 (page 3, r 1) | `r/` | เว็บบอร์ด (ใช้โครงสร้าง paper เป็นฐาน) |
| `docs` | 5 (page 3) | `default/`, `page/` | เอกสารประกอบการใช้งาน/ตัวอย่าง |

**กลไก manifest ของแต่ละโมดูล:** ไฟล์ `manifest.<name>.php` ลงทะเบียนเมนู (`menu(...)`) และสิทธิ์ (`cfg('<name>.permission', ...)`) ให้ระบบ เช่น `manifest.admin.php` ลงทะเบียน `admin` ด้วยสิทธิ์ `access administrator pages`, `manifest.paper.php` ลงทะเบียนสิทธิ์รวม `input format type php` และ `input format type script` ไว้ในชุดสิทธิ์ของ paper

**กลไก install:** ไฟล์ `module.<name>.install.php` สร้างตาราง/ชนิดเนื้อหาเริ่มต้น (calendar สร้างตาราง `calendar`/`calendar_room`, forum/paper สร้าง content type ใน `topic_types`) และถูกเรียกผ่าน `process_install_module()`/`module_install()` ใน [class.core.function.php](./lib/class.core.function.php)

### 7.8 `assets/`

| ไฟล์ | บทบาท |
|---|---|
| [conf.default.php](./assets/conf/conf.default.php) | ค่าเริ่มต้นของระบบทั้งหมด: `db` (URI ตัวอย่าง), `encrypt_key` (ค่าตัวอย่าง), role เริ่มต้น, การตั้งค่าเว็บ/รูป/นับผู้เข้าชม/หัวข้อ — โหลดเป็นแหล่งแรกของ config |
| [conf.core.json](./assets/conf/conf.core.json) | ค่าเริ่มต้นฝั่ง JSON: `system` (rate limit, login token, log flags), `mail`, `api.allowHosts=["*"]`, `ban`, `user.register`, `zones`, `autoLoader.items` — มี `jwtSecret="Enter Secret Here"` และรหัสผ่านเมลตัวอย่าง |
| [tpl.index.php](./assets/template/tpl.index.php) (337) | เทมเพลตหน้าเว็บหลัก: `<head>`, navigator/header/footer จาก config ผ่าน `eval_php()`, `web.init` ผ่าน `eval()` โดยตรง, โหลด theme CSS/JS |
| [tpl.app.php](./assets/template/tpl.app.php) (212) | เทมเพลตสำหรับแอปมือถือ (WebView) โครงสร้างเดียวกันแต่ตัดส่วนเว็บออก |
| `404.html`, `error.html`, `fatal.html`, `access_denied.html` | เทมเพลตหน้า error ที่ `showError()` ใช้ (มี placeholder `{{ .Name }}`) |

### 7.9 `upgrade/` — สคริปต์อัปเกรดโครงสร้าง DB (6 ไฟล์)

| ไฟล์ | เนื้อหา |
|---|---|
| `2.10.php`, `2.11.php`, `2.12.php` | เพิ่ม index/ฟิลด์ยุคแรก (topic_files, users, property) |
| `3.01.php` (267 บรรทัด) | อัปเกรดใหญ่: เปลี่ยนชื่อฟิลด์, เพิ่ม rating/thread/template/orgid ให้ topic, taggroup/catid ให้ tag |
| `3.20.php` | เพิ่ม `options`/`orgid` ให้ calendar, `areacode` ให้ topic/users/person, `approve` ให้ topic |
| `4.00.php` | เพิ่ม `folder` ให้ topic_files, `data` JSON ให้ bigdata, `css`/`phpBackend`/`script`/`data` ให้ topic_revisions (ฐานของฟีเจอร์เอกสารมีโค้ดในตัว) |

กลไก: `core_version_check()` ใน [class.core.function.php](./lib/class.core.function.php) เปรียบเทียบ `cfg('version.install')` (ใน DB) กับ `cfg('core.version.install')` (`4.0`) เฉพาะผู้ใช้ admin; ถ้าเปิด `version.autoupgrade` จะ `include_once` ไฟล์ upgrade ที่เวอร์ชันสูงกว่าเรียงตามชื่อไฟล์ และบันทึกผลลง `$result[$version]` — ทุกสคริปต์ใช้ `mydb::` แบบเดิมและตรวจ `mydb::columns()` ก่อน `ALTER` เพื่อให้รันซ้ำได้ (idempotent บางส่วน) แต่ไม่มี transaction หรือประวัติการรันแยกต่อสคริปต์

### 7.10 `po/` — ไฟล์แปลภาษา (8 ไฟล์)

| ไฟล์ | บทบาท |
|---|---|
| `core.en.po`, `core.th-utf-8.po`, `core.th-tis-620.po` | พจนานุกรมหลักของ core (โหลดโดย `tr()` ใน [class.core.function.php](./lib/class.core.function.php)) |
| `paper.th.po`, `portal.th-utf-8.po`, `ibuy.th-utf-8.po`, `icar.th-utf-8.po`, `imed.th-utf-8.po` | พจนานุกรมเฉพาะโมดูล (โหลดผ่าน `tr('load', '<module>')`) |

รูปแบบไฟล์ไม่ใช่ gettext `.po` มาตรฐาน แต่เป็นไฟล์ PHP ที่กำหนดตัวแปร `$dict` แล้วถูก `include` โดยตรงใน `tr()` — ภาษาปัจจุบันมาจาก `cfg('lang')` ซึ่ง `SgCore::setLang()` รับจาก `?lang=`/cookie `lang` (อายุ 10 ปี) โดยไม่มี allowlist ภาษา

### 7.11 `js/` และ `css/`

**JavaScript (`js/`, 30 ไฟล์):**

| ไฟล์ | บทบาท |
|---|---|
| [sgui.js](./js/sgui.js) (133 KB, v87) + `sgui.min.js` | UI library หลักของ SoftGanz: AJAX form (`rel`/`done`), inline edit, สื่อสารกับ Flutter WebView/Android, สิทธิ์กล้อง — มี `import('./deprecated/sgui.inlineedit.v1.js')` |
| [library-4.00.js](./js/library-4.00.js) (v6) + `.min.js` | ฟังก์ชันช่วยเหลือทั่วไป: โหลด Google Maps, แท็บ, พิมพ์, Firebase |
| `jquery-3.7.js` (ค่าเริ่มต้นปัจจุบัน) และ `jquery-3.5.js` | jQuery สองเวอร์ชันอยู่คู่กัน เลือกใช้ผ่าน `cfg('jquery.version')` |
| `jquery.form.js` + `jquery.form.v3.js`, `jquery.colorbox.js`, `jquery.confirm.js`, `jquery.elevateZoom-3.0.3.min.js`, `jquery.jeditable.js`, `jquery.ui.datepicker.js`, `jquery.ui.map.js`, `gmaps.js`, `iZoom.min.js` | ปลั๊กอิน jQuery ยุคเก่า (หลายตัวไม่ได้อัปเดตมานาน) |
| [user.register.js](./js/user.register.js), [tools.js](./js/tools.js), [touchevent.js](./js/touchevent.js) | สคริปต์เฉพาะงาน (สมัครสมาชิก, checkbox รวม, สัมผัส) |
| `deprecated/sgui.inlineedit.v1.js`, `old/*.zip` (10 ไฟล์) | โค้ดเก่าและไฟล์บีบอัดเก็บถาวร — ไม่ควรเสิร์ฟขึ้น production |

**CSS (`css/`, 258 ไฟล์รวมโฟลเดอร์ย่อย):** ไฟล์หลักคือ `sgui.css` (5,008 บรรทัด), `simple.css` (4,797), `common.css` (1,337), `basic.css` (962), `selectize.css` (751, ของไลบรารี Selectize), `jquery-confirm.css` (1,140) พร้อมธีม `simple-dark.css`, ฟอนต์ไทย (`font-rsu.css`, `font-thaisand.css`), ไอคอน (`icons.css`) และโฟลเดอร์ `autocomplete/`, `basic/` (jQuery UI 1.10), `fonts/`, `img/`

### 7.12 `external/` — ไลบรารีภายนอกแบบสำเนาติดโปรเจกต์ (76 ไฟล์)

| โฟลเดอร์ | เวอร์ชัน | หมายเหตุ |
|---|---|---|
| `PHPMailer/` | 6.10.0 (มี `composer.json`, `SECURITY.md`) | ใช้โดย `Mail::Send_by_PHPMailer()` — แต่คลาสนั้นยัง `include` path เก่า `modules/phpmail/class.phpmailer.php` และฝังรหัสผ่านไว้ (ดูข้อ 8) |
| `parsedown/Parsedown.php` | 1.8.0 | ใช้โดย `Markdown` model; มีสำเนาซ้ำใน `lib/func.markdown.php` |
| `shuchkin/SimpleXLSX.php`, `SimpleXLSXGen.php` | — | อ่าน/เขียน XLSX ใช้โดย `ImportModel`/`ExportModel` |
| `spreadsheet-reader/excel_reader2.php` | 2.21 | อ่าน Excel 97/2003 รุ่นเก่า |

ไม่มี `composer.lock` หรือกลไกอัปเดต — การตรวจช่องโหว่ของไลบรารีเหล่านี้ต้องทำด้วยมือ

### 7.13 ไฟล์ประกอบอื่น ๆ

| รายการ | บทบาท |
|---|---|
| `.bruno/` (20 ไฟล์ `.bru`) | คอลเลกชันทดสอบ API ของ core (Paper/Node) สำหรับ Bruno — เป็นเอกสารทดสอบ API ที่มีอยู่จริงชิ้นเดียวของโปรเจกต์ |
| `.github/agents/php-seti.agent.md`, `.github/copilot-instructions.md` | คำสั่งสำหรับ AI assistant ของ repo (ไม่มี GitHub Actions workflow) |
| `.vscode/settings.json` | การตั้งค่า VS Code (Prettier + auto-approve คำสั่ง `php -l` ฯลฯ) |

---

## 8. ภาคผนวก ข: ผลการไล่ตรวจความปลอดภัยเชิงลึกทั้ง core

> วิธีตรวจ: ค้นหารูปแบบอันตรายทั่วทั้ง core (`eval(`, `unserialize(`, secret ฝังในโค้ด, การปิดตรวจ SSL, `$_GET/$_POST/$_REQUEST/$_COOKIE/$_FILES` ที่ไหลไปสู่การแสดงผล/คำสั่ง) แล้วอ่านบริบทของแต่ละจุด พบจุด `eval` 14 แห่ง และ `unserialize` 7 แห่ง (รวมจุดที่คอมเมนต์ไว้)

### 8.1 `eval()` — แผนที่ครบทั้งระบบและเงื่อนไขการเข้าถึง

| # | จุด | ข้อมูลที่ถูก eval | ใครควบคุมข้อมูลได้ | ระดับ |
|---|---|---|---|---|
| E1 | `eval_php()` ใน [lib.function.php](./lib/lib.function.php), `SG::eval_php()` ใน [class.sg.php](./lib/class.sg.php) | สตริง PHP/HTML ที่ผู้เรียกส่งมา | โค้ดภายใน + ค่า config (ดู E3) | วิกฤต (เป็นกลไกพื้นฐาน) |
| E2 | `do_php()` ใน [lib.function.php](./lib/lib.function.php) | สตริง PHP | โค้ดภายใน | วิกฤต |
| E3 | `eval('?>'.cfg('web.init'))` ใน [tpl.index.php](./assets/template/tpl.index.php) และ [tpl.app.php](./assets/template/tpl.app.php) | ค่า `web.init` จาก config | ผู้ดูแลเว็บ (แก้ config/DB ได้) | สูง — config ใน DB กลายเป็นโค้ดทันที |
| E4 | `eval_php(cfg('navigator'))`, `eval_php(cfg('web.footer'))`, `eval_php(cfg('web.complete'))` ใน template ทั้งสอง | ค่า config ของเว็บ | ผู้ดูแลเว็บ | สูง — เช่นเดียวกับ E3 |
| E5 | `eval('?>'.$topicInfo->info->body)` ใน `view.paper.content.prepare.php` (core module paper) | เนื้อหาเอกสารที่บันทึกใน DB | ผู้เขียนเอกสารที่มีสิทธิ์ `input format type php` และเมื่อ `cfg('topic.allow.php')=true` (ค่าเริ่มต้นเป็น `true` ใน [conf.default.php](./assets/conf/conf.default.php)) | วิกฤตโดยการออกแบบ — ฟีเจอร์ "เอกสารมีโค้ด PHP" |
| E6 | `eval('?>'.$description)` ใน `page.paper.view.php` | คำอธิบายแท็ก/ชนิดเนื้อหา | ผู้ดูแลแท็ก/ชนิดเนื้อหา | สูง |
| E7 | `eval('?>'.$apiCode)` ใน `api.paper.php`, `api.paper.content.php`, `page.paper.api.php` | คอลัมน์ `phpBackend` ของเอกสาร (`topic_revisions`) | ผู้ใช้ที่มี `right->editBackend` ซึ่ง `PaperModel::get()` กำหนดให้เฉพาะ `is_admin()` เท่านั้น และ `detailUpdate()` ตรวจซ้ำก่อนบันทึก | วิกฤตโดยการออกแบบ แต่กั้นด้วย admin — ต้องคงเงื่อนไขนี้ไว้และตรวจทุกเส้นทางบันทึก |
| E8 | `eval($eval)` ใน [widget.content.php](./widget/widget.content.php) (2 จุด) | pattern `show-title`/`show` จาก widget config แปลง `$field` เป็น `$topic->field` แล้ว eval | ผู้กำหนด widget ในเทมเพลต/เนื้อหา | สูง |
| E9 | `eval('return '.$menuItem->condition.';')` ใน [widget.menu.group.php](./widget/widget.menu.group.php) | เงื่อนไขการแสดงเมนู | ผู้กำหนดเมนู | สูง |

**สรุปเชิงนโยบาย:** `eval` ใน Seti ไม่ใช่บั๊ก แต่เป็น**ฟีเจอร์หลัก** (เอกสารที่รัน PHP ได้, config ที่เป็นโค้ดได้, widget pattern ที่เป็นโค้ดได้) ความปลอดภัยจึงขึ้นกับว่า "ใครเขียนข้อมูลเหล่านั้นได้" ทั้งหมด — ทุกตาราง/ฟิลด์ที่ป้อนเข้า eval ต้องถือว่าเป็นโค้ดปฏิบัติการ และต้องกั้นด้วยสิทธิ์ระดับ admin เท่านั้น พร้อมบันทึก log การแก้ไขทุกครั้ง ปัจจุบันเงื่อนไขนี้มีในเส้นทางของ paper (`editBackend` เฉพาะ admin) แต่ค่าเริ่มต้น `topic.allow.php=true` และเส้นทาง E3/E4/E8/E9 ยังไม่มีการตรวจสิทธิ์ในตัวกลไกเอง

### 8.2 `unserialize()` — แผนที่ครบ

| จุด | ข้อมูล | ความเสี่ยง |
|---|---|---|
| `cfg_db()` ใน [class.core.function.php](./lib/class.core.function.php) (2 จุด) | ค่าในตาราง variable ของ DB | สูง — เขียนตารางได้ = object injection |
| `Cache::get()` ใน [class.common.php](./lib/class.common.php) | คอลัมน์ `data` ของตาราง cache (fallback เมื่อไม่ใช่ JSON) | สูง — เช่นเดียวกับข้างบน |
| `SG\json_decode()` ใน [lib.base.php](./lib/lib.base.php) และ `sg_json_decode()` ใน [lib.sg.php](./lib/lib.sg.php) | สตริงที่ขึ้นต้นด้วย `O` ที่ใดก็ตามที่ฟังก์ชันนี้ถูกเรียก | สูง — ฟังก์ชันใช้ทั่วไปทั้งระบบ |
| `model.paper.php` ใน core module paper | `property` ของเอกสาร | กลาง–สูง |
| `page.admin.log.cache.php` ใน core module admin | ข้อมูล cache ที่ admin ดู | กลาง (ต้องเป็น admin ก่อน) |

### 8.3 Secret และข้อมูลอ่อนไหวที่ฝังในโค้ด/ไฟล์เริ่มต้น

| รายการ | ที่อยู่ | ผลกระทบ |
|---|---|---|
| รหัสผ่าน SMTP `'sgnz2010'` และบัญชี Yahoo ฝังตรงในโค้ด | `Mail::Send_by_PHPMailer()` ใน [class.mail.php](./lib/class.mail.php) | วิกฤต — ใครเห็น repo ก็ใช้บัญชีเมลนี้ได้; ฟังก์ชันนี้ยังอ้าง path เก่าที่ไม่มีอยู่จริง จึงอาจเป็นโค้ดตายที่ยังเก็บรหัสผ่านไว้ |
| `jwtSecret = "Enter Secret Here"` | [conf.core.json](./assets/conf/conf.core.json) | วิกฤตถ้าไม่เปลี่ยน — ปลอม login token ได้ |
| `encrypt_key = '# place your key...'` | [conf.default.php](./assets/conf/conf.default.php) | วิกฤตถ้าไม่เปลี่ยน — ถอดรหัสผ่านทุกคนได้ (ร่วมกับ C1) |
| `db = mysql://username:password@localhost/database` | [conf.default.php](./assets/conf/conf.default.php) | ต่ำ — เป็นค่าตัวอย่าง แต่เตือนว่าโครงสร้าง config เก็บรหัสผ่าน DB เป็นข้อความล้วนในไฟล์ PHP |
| `api.allowHosts = ["*"]` | [conf.core.json](./assets/conf/conf.core.json) | กลาง — ถ้า `ApiModel` ใช้ค่านี้ตรวจต้นทาง API จะเปิดกว้างทุก host |
| ปิดตรวจ SSL ของ curl (`SSL_VERIFYHOST=0`, `SSL_VERIFYPEER=false`) | `api()` ใน [lib.base.php](./lib/lib.base.php) และ `Mail::Send()` สาขา URL ภายนอกใน [class.mail.php](./lib/class.mail.php) | สูง — ถูก MITM ได้ (ต่างจาก `Firebase` และ `ApiModel` ที่ตั้งค่าตรวจสอบถูกต้อง) |

### 8.4 XSS — พื้นผิวที่พบจากการไล่ทั้ง core

- **Widget rendering ไม่ escape**: `Widget::renderWidgetContainerStart()` ใน [widget.systems.php](./widget/widget.systems.php) ต่อ `id`/`class`/`href`/`style`/`data-*` ลง HTML โดยตรง และ `renderEachChildWidget()` ใส่ child ที่เป็นสตริงลงตรง ๆ — ปลอดภัยเฉพาะเมื่อผู้เรียกส่งค่าที่สะอาดแล้วเท่านั้น
- **`view_form()` เดิม** ใน [view.form.php](./view/view.form.php) ใส่ `value`, `label`, `options` ลง HTML โดยไม่ escape ในหลายจุด (มี escape เฉพาะปุ่มบางจุด)
- **`message()`** ใน [class.core.function.php](./lib/class.core.function.php) ใส่คำอธิบายลง HTML โดยตรง (ระบุไว้แล้วในข้อ 3.4 M1)
- **หน้า admin แสดงข้อมูลผู้ใช้โดยตรง**: หลายหน้าใน `core/modules/admin` ประกอบ HTML จากข้อมูลใน DB (ชื่อผู้ใช้, อีเมล, ข้อความ log) ด้วยการต่อสตริง — ถ้าข้อมูลเหล่านั้นมี markup จะกลายเป็น stored XSS ในบริบท admin
- **จุดที่ดี**: `showError()` escape ค่าจาก request แล้ว, `loadJS()` ใช้ `readfile` + `realpath` containment (งาน hardening ที่บันทึกใน `.progress.md`), `Request::getValue()` ตัดแท็กออกจากค่าที่รับมาโดยอัตโนมัติเมื่อผู้ใช้ไม่มีสิทธิ์ `input format type script`

### 8.5 ประเด็นเฉพาะโมดูลใน core ที่พบเพิ่ม

| ประเด็น | รายละเอียด |
|---|---|
| หน้า `admin/user/password/view` แสดงรหัสผ่านจริง | [page.admin.user.password.view.php](./modules/admin/user/page.admin.user.password.view.php) ถอดรหัสและแสดงรหัสผ่านของผู้ใช้รายใดก็ได้ (กั้นเฉพาะ `uid==1`) — เป็นผลโดยตรงจาก C1 และควรลบออกพร้อมกับการเปลี่ยนไปใช้ password hash |
| `phpinfo()` เปิดผ่านหน้า admin | `AdminConfigPhpinfo` ใน [page.admin.config.phpinfo.php](./modules/admin/config/page.admin.config.phpinfo.php) เรียก `phpinfo()` แล้ว `die` โดยไม่มีการตรวจสิทธิ์ในตัวหน้าเอง (พึ่งสิทธิ์เมนู `access administrator pages` เท่านั้น) |
| หน้า FTP โอนไฟล์ระหว่างเซิร์ฟเวอร์ | `admin_ftp()` ใน [page.admin.ftp.php](./modules/admin/page.admin.ftp.php) รับ host/user/password/พอร์ตจาก POST แล้วเชื่อม FTP/FTPS — เป็นเครื่องมือ admin ที่มีประโยชน์แต่ต้องกั้นสิทธิ์และไม่เก็บรหัสผ่านในฟอร์ม |
| `mysqldump` แบบ `SELECT ... INTO OUTFILE` | [page.admin.site.mysqldump.php](./modules/admin/site/page.admin.site.mysqldump.php) สร้างชื่อไฟล์จากชื่อตารางที่เลือกและเขียนลงโฟลเดอร์อัปโหลด — ต้องตรวจชื่อตารางและสิทธิ์ไฟล์อย่างเข้มงวด |
| `Log as user` (สวมรอยผู้ใช้) | [page.admin.user.logas.name.php](./modules/admin/user/page.admin.user.logas.name.php) ให้ admin เข้าสู่ระบบแทนผู้ใช้ใดก็ได้ (ยกเว้น root/softganz) โดยเก็บ session เดิมไว้ใน `$_SESSION['logas']` — ควรบันทึก log ทุกครั้งและจำกัดเวลา |
| หน้า `system/info` เปิด CORS ทั้งหมด | `SystemInfo` ใน [page.system.info.php](./modules/system/page.system.info.php) ตั้ง `Access-Control-Allow-Origin: *` และคืนเวอร์ชัน core/DB ให้ผู้ไม่ต้อง login — ข้อมูลระดับต่ำแต่ไม่จำเป็น |
| หน้า `system/ip` เชื่อ header ปลอมได้ | [page.system.ip.php](./modules/system/page.system.ip.php) อ่าน `HTTP_CLIENT_IP`/`HTTP_X_FORWARDED_FOR` ก่อน `REMOTE_ADDR` — ใช้แสดงผลอย่างเดียวจึงเสี่ยงต่ำ แต่ห้ามนำไปใช้ตัดสินสิทธิ์ |
| หน้า `system/database` ใช้ raw identifier | [page.system.database.php](./modules/system/page.system.database.php) ใช้รูปแบบ `$TABLE$`/`$FIELDNAME$` ของ DB layer กับค่าจาก request (กั้นด้วย `is_admin()` ใน `rightToBuild()`) — เป็นตัวอย่างการใช้ช่องทาง raw ที่ต้องคงเงื่อนไข admin ไว้เสมอ |
| API signin รับรหัสผ่านทาง header | `SigninApi` ใน [api.signin.php](./modules/api/api.signin.php) อ่าน `HTTP_USERNAME`/`HTTP_PASSWORD` — ทำงานได้แต่รหัสผ่านใน header มีโอกาสถูกบันทึกใน log ของ proxy ได้ง่ายกว่า body |
| API user ค้นหาผู้ใช้ | `UserApi` ใน [api.user.php](./modules/api/api.user.php) มีเงื่อนไข `i()->ok` และ `_HOST == _REFERER` (ยกเว้น admin) — เป็นการป้องกันที่ดี แต่ `_REFERER` ปลอมได้ จึงไม่ควรใช้เป็นด่านความปลอดภัยหลัก |

### 8.6 ประเด็นด้านการตั้งค่าเริ่มต้น (ค่าเริ่มต้นที่ไม่ปลอดภัย)

| ค่าเริ่มต้น | ที่อยู่ | ข้อเสนอ |
|---|---|---|
| `topic.allow.php = true` | [conf.default.php](./assets/conf/conf.default.php) | เปลี่ยนเป็น `false` เป็นค่าเริ่มต้น เปิดเฉพาะเว็บที่ต้องการฟีเจอร์เอกสาร PHP |
| `member.signin.checkip = false` | [conf.default.php](./assets/conf/conf.default.php) | พิจารณาเปิดเมื่อใช้งานจริง (ผูก session กับ IP) |
| `version.autoupgrade = false` | [conf.default.php](./assets/conf/conf.default.php) | คงไว้ — ถูกต้องแล้วที่ต้องให้ admin กดอัปเกรดเอง |
| `error_reporting` ระดับ `E_ALL` ตัด warning/notice | [conf.default.php](./assets/conf/conf.default.php) และ [core.php](./core.php) ตั้ง `E_ALL` ตอนเริ่ม | ตั้งค่าจริงที่ระดับเซิร์ฟเวอร์และไม่แสดงผลบน production |
| `api.allowHosts = ["*"]` | [conf.core.json](./assets/conf/conf.core.json) | เปลี่ยนเป็น allowlist ของโดเมนที่ใช้งานจริง |

---

## 9. บทสรุปเพิ่มเติมจากการไล่ตรวจทั้ง core

การไล่ตรวจครบทั้งโฟลเดอร์ `core` (436 ไฟล์ PHP) ยืนยันภาพเดิมจากข้อ 6 และเพิ่มข้อเท็จจริงสำคัญ 4 ประการ:

1. **`eval` คือสถาปัตยกรรม ไม่ใช่จุดบกพร่องเดี่ยว** — พบ 14 จุดทั่ว core ตั้งแต่ template หลัก (`web.init`, navigator, footer) ไปจนถึงฟีเจอร์เอกสารของ paper module ที่ให้เอกสารรัน PHP และมี API ของตัวเองได้ ความปลอดภัยของระบบจึงเท่ากับความปลอดภัยของ "ใครแก้ config/เอกสารที่มีโค้ดได้" — เส้นทางของ paper ทำถูกแล้วในระดับหนึ่ง (เฉพาะ admin เท่านั้นที่แก้ `phpBackend` ได้) แต่ค่าเริ่มต้น `topic.allow.php=true` และกลไก config-as-code ยังเปิดกว้างเกินไป
2. **ชั้นข้อมูลมี 3 ชั้นซ้อนกันจริง** — `Softganz\DB` (PDO, engine-based), `MyDb` (mysqli เดิม) และโค้ดที่ต่อ SQL เองในบางหน้า admin — การปิดช่อง SQL injection ต้องไล่ทั้งสามชั้น ไม่ใช่เฉพาะ engine ใหม่
3. **core modules คือพื้นผิวโจมตีที่ใหญ่ที่สุด** — 268 ไฟล์ใน `core/modules` มีทั้งเครื่องมือทรงพลัง (ติดตั้งเว็บ, สำรอง DB, FTP, ดูรหัสผ่าน, สวมรอยผู้ใช้, `phpinfo`) ที่พึ่งสิทธิ์เมนูเป็นหลัก การตรวจสิทธิ์รายหน้า (`rightToBuild`) มีไม่ครบทุกหน้า จึงควรทำให้เป็นมาตรฐานบังคับสำหรับหน้า admin ทั้งหมด
4. **งาน hardening ที่ทำไปแล้วมีจริงและควรต่อยอด** — `.progress.md` บันทึกการปิด `coreSwitch`, แก้ path traversal ใน `loadJS()`, เพิ่ม security headers และทำ error template แบบ whitelist/escape ไว้แล้ว ทิศทางที่เหลือคือปิดประเด็น P0 ในข้อ 4.1 (รหัสผ่านแบบ hash, JWT/Google, CSRF, session cookie, เลิก `unserialize`) และเปลี่ยนค่าเริ่มต้นที่ไม่ปลอดภัยในข้อ 8.6

ลำดับงานที่แนะนำหลังการไล่ตรวจครั้งนี้: (1) เปลี่ยนค่าเริ่มต้น `topic.allow.php` เป็น `false` และตรวจสิทธิ์ทุกเส้นทางที่เขียนข้อมูลเข้า `eval`; (2) ลบหน้าแสดงรหัสผ่านและฝังรหัสผ่าน SMTP ออกจากโค้ด; (3) ทำ P0 ทั้งชุดในข้อ 4.1; (4) บังคับ `rightToBuild` ให้ทุกหน้าใน core module `admin` และ `system`; (5) เก็บกวาด `js/old`, `js/deprecated` และไลบรารีซ้ำออกจากพื้นที่เสิร์ฟ

---

## ภาคผนวก ค: แผนที่ไฟล์สำคัญใน core (ฉบับย่อ)

| ไฟล์ | บทบาท |
|---|---|
| [core.php](./core.php) | Bootstrap: constants, error handler, autoloader, `cfg()`, security headers, static file serving |
| [class.core.controller.php](./lib/class.core.controller.php) | `R`, `SgCore`: config loading, resource resolver, widget/template loading, `processController`/`processMenu` |
| [class.core.function.php](./lib/class.core.function.php) | ฟังก์ชันกลาง: `R()`, `controller()`, `user_access()`, `menu()`, `apiSuccess/apiError`, `rateLimit()` |
| [class.core.init.php](./lib/class.core.init.php) | Init ต่อ request: domain, โหลดไลบรารี, config, DB, session, login, theme |
| [class.db.php](./lib/class.db.php) | Facade `Softganz\DB` + `DbSelect`/`DbQuery`/`DbException` |
| [class.db.engine.mariadb.php](./lib/class.db.engine.mariadb.php) / [class.db.engine.progress.php](./lib/class.db.engine.progress.php) | Engine ของ MariaDB/MySQL และ ProgressDB |
| [class.mydb.php](./lib/class.mydb.php) | DB layer เดิมบน mysqli (ยังถูกสร้างใน init) |
| [class.common.php](./lib/class.common.php) | `Session` (DB), `Cache`, `Timer`, `Jwt`, `Firebase`, `Url`, `Request` |
| [model.user.php](./model/model.user.php) | ผู้ใช้: สร้าง/เปลี่ยนรหัสผ่าน, login, `checkLogin()` |
| [lib.sg.php](./lib/lib.sg.php) / [lib.function.php](./lib/lib.function.php) / [lib.base.php](./lib/lib.base.php) | ฟังก์ชันช่วยเหลือทั่วไป (วันที่, ข้อความ, เข้ารหัสเดิม, `eval` เดิม) |
| [lib.define.php](./lib/lib.define.php) | ค่าคงที่ `_HTTP_*`, `_ERROR_MSG_*` ฯลฯ |
| [widget/](./widget) / [view/](./view) / [model/](./model) | Widget, view และ model ระดับ core |
| [assets/conf/](./assets/conf) / [assets/template/](./assets/template) | Config เริ่มต้นของ core และ template ของหน้า error |

---

| [widget.systems.php](./widget/widget.systems.php) | คลาสพื้นฐาน Widget ทั้งหมด: `Widget`, `Scaffold`, `AppBar`, `Page`, `PageApi` |

| [upgrade/](./upgrade) | สคริปต์อัปเกรดโครงสร้าง DB รายเวอร์ชัน (2.10–4.00) ผ่าน `core_version_check()` |

| [po/](./po) | พจนานุกรมแปลภาษาแบบไฟล์ PHP (`$dict`) โหลดโดย `tr()` |

| [external/](./external) | ไลบรารีภายนอกแบบสำเนา: PHPMailer 6.10.0, Parsedown 1.8.0, SimpleXLSX, spreadsheet-reader |

| [modules/](./modules) (core modules) | โมดูลระบบ 9 โมดูล: admin, system, paper, calendar, api, my, code, forum, docs |
