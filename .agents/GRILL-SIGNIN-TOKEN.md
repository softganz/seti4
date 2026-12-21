# GRILL: Sign-in Token Hardening (บันทึกการสัมภาษณ์)

บันทึกการสัมภาษณ์เพื่อปรับปรุงการสร้างและตรวจสอบ token ตอน sign in ให้ปลอดภัยขึ้น ยังไม่มีการตัดสินใจสุดท้าย (ยังไม่ได้อัปเดต CONTEXT ADR)

## คำขอเริ่มต้น

1. ต้องการปรับปรุงการสร้าง token และการตรวจสอบ token ตอน sign in ให้ปลอดภัยกว่าปัจจุบัน
2. บันทึกเอกสาร grill ไว้ใน folder `.agents`

## ข้อเท็จจริงจากโค้ด

- การสร้าง token อยู่ใน `UserModel::signInProcess()` ของ [model.user.php](/Users/httpdocs/cms/seti4.00/core/model/model.user.php:670)
  - สร้าง JWT HS256 ด้วย payload `id`, `username`, `name`, `roles`, `exp` และ secret จาก `cfg('system')->loginToken->jwtSecret`
  - JWT นี้ถูกใช้เป็นค่า cookie และเป็น key ของ cache `user:<token>` โดยตรง
- fallback เมื่อ JWT ยาวเกิน 1000 ตัวอักษร ใช้ `md5(uniqid(rand(), true))` ซึ่งคาดเดาได้ (`rand()` และ `uniqid()` ไม่ใช่ CSPRNG)
- การตรวจสอบ token ตอนขอ user (`getUser` และ `isSignedIn`) ทำเพียง lookup ใน cache ด้วยสตริงทั้งก้อน ไม่เรียก `Jwt::isValid()` จึงไม่ตรวจลายเซ็นและ `exp` ของ JWT เลย
- payload ของ JWT ถูก base64 แต่ไม่ได้เข้ารหัส จึงเปิดเผย username, name และ roles ให้เห็นได้จาก cookie
- token รับจากสามทาง: header `Authorization`, query/body `token` และ cookie ค่า `token` จาก `Request::all()` ทำให้ token อาจรั่วผ่าน URL, log หรือ referer
- cookie ตั้ง `secure`, `httponly` และ `samesite=Lax` แล้ว ใน `setUserCookie()`
- `signInProcess()` ไม่เรียก `session_regenerate_id()` ก่อนตั้งค่า `$_SESSION['user']`
- `member.signin.checkip` ปิดอยู่ตามค่าเริ่มต้นใน [conf.default.php](/Users/httpdocs/cms/seti4.00/core/assets/conf/conf.default.php:104)
- `jwtSecret` ใน [conf.core.json](/Users/httpdocs/cms/seti4.00/core/assets/conf/conf.core.json:61) มีค่า placeholder `Enter Secret Here`
- `externalSignIn` (ฝั่ง Google) เรียก `Jwt::isValid($credential)` โดยไม่ส่ง secret จึงใช้ค่าเริ่มต้น `'secret'` ใน [class.common.php](/Users/httpdocs/cms/seti4.00/core/lib/class.common.php:861)
- `user.code` ที่บรรทัด 112 ใช้ `md5(uniqid(rand()))` เช่นเดียวกัน (ยังไม่ชัดว่าอยู่ในขอบเขตนี้หรือไม่)

## ประเด็นที่ต้องพิจารณา

- JWT ทำหน้าที่เป็นแค่ token ทึบ เพราะการยืนยันจริงคือการค้นใน cache อยู่แล้ว ทำให้ลายเซ็นและ payload ไม่มีความหมายด้านความปลอดภัย
- ค่า cookie ที่ตรวจด้วยลายเซ็นได้ต้องมีการยืนยันทุก request หรือไม่ หรือควรเปลี่ยนเป็น token แบบสุ่มที่ฝั่ง server เก็บสถานะเอง

- หน้า admin cache log ([page.admin.log.cache.php](/Users/httpdocs/cms/seti4.00/core/modules/admin/log/page.admin.log.cache.php)) แสดงข้อมูลจาก `%cache%` โดยค้นด้วย `cid` ซึ่งเป็น token ดิบ จึงหมายความว่า token ถูกเก็บเป็น plaintext ในฐานข้อมูลและผู้ดูแลเห็นได้

## คำถามที่ผู้ใช้ถาม

- ถ้าปรับปรุงกระบวนการ JWT แล้ว จะปลอดภัยเพียงพอหรือไม่

## คำตอบเบื้องต้น

- การปรับ JWT อย่างเดียวไม่พอ เพราะ token เป็น bearer token ผู้ที่ได้ไปจะใช้ได้จนหมดอายุ
- ความเสี่ยงหลักคือการขโมย token (XSS, token ใน URL, log, การเข้าถึง `%cache%`) ซึ่ง JWT ไม่ได้แก้
- JWT ยกเลิกไม่ได้ด้วยตัวเอง ต้องตรวจสถานะฝั่ง server ทุกครั้งอยู่ดี (logout ปัจจุบันลบ cache)
- ถ้าปรับครบ (secret ที่แข็งแรงและถูกตรวจลายเซ็น, ตรวจ `exp`, ตรวจสถานะใน cache, เก็บ key เป็น hash ไม่ใช่ token ดิบ, ไม่รับ token จาก URL, `session_regenerate_id()` เมื่อ sign in, ลบ fallback `md5(uniqid())`) ก็ถือว่าเพียงพอสำหรับระบบนี้
- token แบบสุ่มที่ server เก็บสถานะ (ข้อ ข) ได้ผลด้านความปลอดภัยเทียบเท่าและง่ายกว่า เพราะไม่ต้องจัดการ secret และไม่มีข้อมูลผู้ใช้รั่วใน cookie

## คำถามที่ยังไม่ได้รับคำตอบ

- เลือกรูปแบบ token: (ก) คง JWT และเพิ่มการตรวจลายเซ็นกับ `exp` ทุก request หรือ (ข) เปลี่ยนเป็น token สุ่มจาก `random_bytes()` ที่ server เก็บสถานะใน cache แล้วไม่ใส่ข้อมูลผู้ใช้ไว้ใน token
