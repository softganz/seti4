# SIGNIN TOKEN CONTEXT

บริบทการสร้างและตรวจสอบ token ตอน sign in ของโปรเจกต์ Seti (core): คำศัพท์และการตัดสินใจเชิงสถาปัตยกรรม อ้างอิงจาก [GRILL-SIGNIN-TOKEN.md](/Users/httpdocs/cms/seti4.00/core/.agents/GRILL-SIGNIN-TOKEN.md)

## Ubiquitous Language

| คำ                    | ความหมาย                                                                                              |
| --------------------- | ----------------------------------------------------------------------------------------------------- |
| Sign-in token         | ค่าที่ออกให้หลัง `signInProcess()` สำเร็จ เก็บใน cookie `cfg('cookie.id')` และใช้เป็น key ของ cache `user:<token>` |
| Bearer token          | token ที่ใครถือไว้ก็ถูกยอมรับเป็นผู้ใช้นั้น ไม่ผูกกับเครื่องหรือการยืนยันเพิ่มเติม                    |
| JWT claims            | ข้อมูลใน payload ของ JWT ได้แก่ `id`, `username`, `name`, `roles`, `exp`                              |
| Token signature       | ลายเซ็น HMAC-SHA256 ของ JWT ตรวจด้วย `Jwt::isValid()` และ secret จาก `cfg('system')->loginToken->jwtSecret` |
| Token lookup key      | ค่า `cid` ในตาราง `%cache%` ที่เป็น hash ของ token (ไม่ใช่ token ดิบ)                                 |
| Server-side state     | ข้อมูล session ใน cache ที่ใช้ยืนยันว่า token ยังใช้ได้ (ยกเลิกได้ด้วยการลบ cache)                    |
| Token in URL          | การส่ง token ผ่าน query string หรือ body ชื่อ `token` (รับจาก `Request::all('token')`)                 |
| Session fixation      | การใช้ session id เดิมหลัง sign in ทำให้ผู้โจมตีที่รู้ค่านั้นเข้าเป็นผู้ใช้ได้                         |
| Weak fallback         | ค่า token ที่สร้างด้วย `md5(uniqid(rand()))` ซึ่งไม่ใช่ CSPRNG                                       |

## Architecture Decision Records

### ADR-001: คง JWT HS256 เป็นรูปแบบ sign-in token

- **สถานะ:** Accepted
- **บริบท:** ระบบใช้ JWT อยู่แล้วและเปลี่ยนรูปแบบ token จะกระทบ cookie และ cache ทั้งระบบ
- **การตัดสินใจ:** ใช้ JWT HS256 ต่อไป และทำให้ปลอดภัยตาม ADR-002 ถึง ADR-007
- **ผลที่ตามมา:** ต้องจัดการ secret และ payload ที่เปิดเผยได้ (ดู ADR-006)

### ADR-002: ตรวจลายเซ็นและ `exp` ทุกครั้งก่อนใช้ token

- **สถานะ:** Accepted
- **บริบท:** `getUser()` และ `isSignedIn()` ปัจจุบันค้นเฉพาะใน cache ไม่ตรวจลายเซ็น
- **การตัดสินใจ:** ก่อนค้น cache ต้องตรวจลายเซ็นและ `exp` ด้วย `Jwt::isValid()` ถ้าไม่ผ่านให้ถือว่าไม่ได้ sign in
- **ผลที่ตามมา:** token ที่ปลอมหรือหมดอายุถูกปฏิเสธก่อนแตะ cache
- **หมายเหตุ:** `Jwt::isValid()` ไม่ตรวจ header `alg` ต้องเพิ่มการตรวจว่าเป็น `HS256` เท่านั้น

### ADR-003: Secret ต้องแข็งแรงและไม่ใช้ค่าเริ่มต้น

- **สถานะ:** Accepted
- **บริบท:** `jwtSecret` ใน [conf.core.json](/Users/httpdocs/cms/seti4.00/core/assets/conf/conf.core.json) เป็น placeholder และ `Jwt::generate()` / `Jwt::isValid()` มีค่าเริ่มต้น `'secret'`
- **การตัดสินใจ:** ใช้ secret จาก config file อย่างน้อย 32 ไบต์สุ่ม ห้ามเป็น placeholder และห้ามใช้ค่าเริ่มต้น `'secret'` ถ้าไม่มี secret ให้ fail closed (ไม่ออก token)
- **ผลที่ตามมา:** ต้องตั้งค่า secret ก่อน deploy และห้าม commit ค่าจริงลง repo (แนวทางเดียวกับ ADR-007 ของ PASSWORD-CONTEXT)

### ADR-004: เก็บ key ใน cache เป็น hash ของ token

- **สถานะ:** Accepted
- **บริบท:** [page.admin.log.cache.php](/Users/httpdocs/cms/seti4.00/core/modules/admin/log/page.admin.log.cache.php) แสดงข้อมูล `%cache%` ตาม `cid` ทำให้ token ดิบถูกเก็บและเห็นได้
- **การตัดสินใจ:** ใช้ `hash('sha256', $token)` เป็น `cid` ของ `user:` และคำนวณซ้ำทุกครั้งที่ lookup และ logout (`clearUserCookie` / `Cache::clear`)
- **ผลที่ตามมา:** ผู้ที่เข้าถึง `%cache%` ได้จะไม่ได้ token ที่ใช้งานได้ ต้องปรับการค้นและการลบใน `signInProcess`, `externalSignIn`, `isSignedIn`, `getUser` และ logout

### ADR-005: Token ต้องมาจาก cookie หรือ header เท่านั้น

- **สถานะ:** Accepted (รอยืนยันการใช้งานจริง ดูคำถามค้าง)
- **บริบท:** `getUser()` และ `isSignedIn()` รับ token จาก `Request::all('token')` ซึ่งอาจรั่วผ่าน URL, log และ referer
- **การตัดสินใจ:** ยกเลิกการรับ token จาก query/body และรับจาก header `Authorization: Bearer` หรือ cookie เท่านั้น
- **ผลที่ตามมา:** client ที่ส่ง `?token=` จะใช้ไม่ได้ ต้องหาทางย้ายก่อน

### ADR-006: จำกัด payload ของ JWT

- **สถานะ:** Accepted
- **บริบท:** payload ถูก base64 ไม่ได้เข้ารหัส จึงเปิดเผย username, name และ roles ใน cookie
- **การตัดสินใจ:** ให้ payload เหลือเฉพาะ `id`, `exp` และค่าที่จำเป็นต่อการระบุ session ส่วนข้อมูลอื่นให้อ่านจาก cache ตาม `uid` หรือ `server-side state`
- **ผลที่ตามมา:** ข้อมูลที่ต้องใช้ฝั่ง client ต้องดึงจาก server

### ADR-007: สร้าง session ใหม่และลบ fallback ที่อ่อนแอ

- **สถานะ:** Accepted
- **การตัดสินใจ:**
  - เรียก `session_regenerate_id(true)` ทุกครั้งที่ sign in สำเร็จ
  - ลบ fallback `md5(uniqid(rand(), true))` ใน `signInProcess()` ถ้า JWT ยาวเกินเกณฑ์ให้ error แทน
  - เปลี่ยน `user.code` ที่ใช้ `md5(uniqid(rand()))` ไปใช้ `random_bytes()` ถ้าอยู่ในขอบเขต (ดูคำถามค้าง)
- **ผลที่ตามมา:** ลดการคาดเดา token และ session fixation

### ADR-008: Google credential ต้องยืนยันด้วย Google เท่านั้น

- **สถานะ:** Accepted
- **บริบท:** `signInProcess()` เรียก `Jwt::isValid($credential)` โดยไม่ส่ง secret จึงใช้ค่าเริ่มต้น `'secret'`
- **การตัดสินใจ:** ไม่ใช้ HMAC secret ของระบบตรวจ Google ID token ให้ใช้ `UserAuthModel::verifyGoogleIdToken()` เป็นการยืนยันหลัก
- **ผลที่ตามมา:** ต้องแก้ path นี้พร้อมกับ ADR-002

### ผลการ implement

- ADR-002: ใช้ `UserAuthModel::verifySessionToken()` ที่ตรวจเอง ไม่ใช้ `Jwt::isValid()` เพราะ `Jwt::isValid()` ใช้ `base64_decode` กับ base64url และไม่ตรวจ `alg`
- ADR-004: `sessionCacheId()` คืน `user:` + `sha256(token)` ใช้กับ sign in, external sign in, `getUser`, `isSignedIn`, logout, logas และ `page.imed.api.user.php`
- ADR-005: ลบการรับ token จาก `Request::all('token')` ทั้งใน `getUser` และ `isSignedIn`
- ADR-006: payload เหลือ `id`, `exp`, `jti` (`jti` สุ่มทำให้ token ไม่ซ้ำแม้ออกในวินาทีเดียวกัน)
- ADR-007: ลบ fallback md5, `session_regenerate_id(true)` ใน sign in และ external sign in, เปลี่ยน `user.code` เป็น `bin2hex(random_bytes(16))`
- ADR-008: Google branch อ่าน claims โดยไม่ใช้ HMAC secret และให้ `verifyGoogleIdToken()` ตรวจลายเซ็น
- External sign in (firebase, google, psu, green) ออก JWT ของระบบเอง แทนการใช้ token ของ provider เป็น session

### ผลกระทบ

- หลัง deploy ผู้ใช้ที่ sign in อยู่จะถูกให้ sign in ใหม่ เพราะ cache key เปลี่ยนเป็น hash
- ต้องตั้ง `system.loginToken.jwtSecret` เป็นค่าสุ่มอย่างน้อย 32 ตัวอักษรก่อน deploy ไม่งั้น sign in จะตอบ error
- ตรวจแล้วด้วยสคริปต์ชั่วคราวสำหรับ `verifySessionToken` (ผ่าน 9 กรณี รวม tampered, expired, alg none, secret ผิด, placeholder)
- ยังไม่ได้ทดสอบ sign in จริงกับฐานข้อมูลและ browser

### ADR-009: Session เดิมใช้ต่อได้ และ rotate เป็น token รูปแบบใหม่

- **สถานะ:** Accepted
- **บริบท:** session ที่ออกก่อนการเปลี่ยนแปลงเก็บที่ key `user:<token ดิบ>` และ token เป็น JWT ที่ไม่มี `jti`
- **การตัดสินใจ:**
  - ถ้า token ผ่านการยืนยันลายเซ็นและ `exp` แต่ไม่มี row ที่ key hash และไม่มี `jti` ให้ค้น key เดิม แล้วย้าย row ไปที่ key hash
  - เมื่อใช้งานผ่าน cookie และ token เป็นรูปแบบเดิม ให้ออก token ใหม่ ย้าย row ไป key ใหม่ และตั้ง cookie ใหม่
  - session ที่ใช้ผ่าน Authorization header จะถูกย้าย key แต่ไม่ rotate เพราะไม่มีช่องทางส่ง token ใหม่กลับไปให้ client
- **ผลที่ตามมา:** ผู้ใช้เดิมไม่ต้อง sign in ใหม่หลัง deploy ถ้า `jwtSecret` ไม่เปลี่ยน
- **หมายเหตุ:** fallback นี้ต้องคงไว้จนกว่า session เดิมหมดอายุ จากนั้นลบได้

## Open Items

- ยังไม่ได้ทดสอบ end-to-end กับฐานข้อมูลและ cache จริง
- `page.imed.api.user.php` ยังค้น key hash โดยตรง session เดิมที่ยังไม่เคยผ่าน `getUser` จะใช้ไม่ได้จนกว่าจะ sign in ใหม่หรือผ่าน `getUser` ก่อน
- rotate เป็นระยะให้ session ที่ใช้ token รูปแบบใหม่อยู่ ยังไม่ได้ทำ
- ตรวจ `UserAuthModel::sessionCacheId()` กับ `page.imed.api.user.php` ว่า imed ยังรับ token รูปแบบเดิมจากแอปได้
