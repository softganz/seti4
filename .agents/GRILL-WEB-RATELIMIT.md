# GRILL: Web Access Rate Limit (บันทึกการสัมภาษณ์)

บันทึกการสัมภาษณ์เพื่อออกแบบการปรับ rate limit สำหรับการเข้าถึงเว็บ ยังไม่มีการตัดสินใจสุดท้าย (ยังไม่ได้อัปเดต CONTEXT ADR)

## คำขอเริ่มต้น

1. จำกัดเฉพาะ user ที่ยังไม่ได้ login ส่วน user ที่ login แล้วไม่เข้ากระบวนการนี้
2. Block ในระดับ IP
3. ถามว่าใช้ตาราง `%user_attempts%` ได้หรือไม่

## ข้อเท็จจริงจากโค้ด

- rate limit ทั่วไปอยู่ที่ [class.core.init.php](/Users/httpdocs/cms/seti4.00/core/lib/class.core.init.php:447) เรียก `rateLimit()` ใน [class.core.function.php](/Users/httpdocs/cms/seti4.00/core/lib/class.core.function.php:1386)
- `rateLimit()` นับใน `$_SESSION` ใช้กับทุก request ไม่แยก login หรือไม่ login
- `%user_attempts%` ถูกสร้างใน [4.50.php](/Users/httpdocs/cms/seti4.00/core/upgrade/4.50.php) และ [page.admin.install.php](/Users/httpdocs/cms/seti4.00/core/modules/admin/page.admin.install.php) มีคอลัมน์ `ip`, `uid`, `attempts`, `firstAt`, `blockedUntil`
- ตารางนี้ใช้กับ login ที่ล้มเหลวแล้ว ตาม [model.user.php](/Users/httpdocs/cms/seti4.00/core/model/model.user.php) โดยแถว IP tier ใช้ `uid = 0`
- [LOGINRATELIMIT-CONTEXT.md](/Users/httpdocs/cms/seti4.00/core/.agents/LOGINRATELIMIT-CONTEXT.md) ADR-001 ระบุว่าการนับใน session หลีกเลี่ยงได้ด้วยการลบ cookie

## ประเด็นที่ต้องพิจารณา

- การใช้ `%user_attempts%` กับทุก request ของ anonymous จะชนกับความหมายของแถว login (uid = 0) จึงต้องตัดสินใจเรื่องการแยกความหมายก่อน

## คำตอบที่ได้รับ

- **แทนที่** การนับใน session ของ `rateAccessLimit` เดิม (ไม่ทำงานควบคู่)
- นับเฉพาะ **page load และ API** ที่วิ่งผ่าน framework ไม่นับ static, asset, JS/CSS (ที่ให้ nginx หรือ `core->loadJS` ส่งตรง)

## ข้อเท็จจริงเพิ่มเติมเรื่องตาราง

- คอลัมน์ `uid` ของ `%user_attempts%` เป็น `int(10) unsigned` (ตาม [4.50.php](/Users/httpdocs/cms/seti4.00/core/upgrade/4.50.php)) จึงเก็บ `-1` ไม่ได้ ค่าติดลบจะถูกปฏิเสธหรือกลายเป็นค่าบวกขนาดใหญ่
- คีย์หลักคือ `(ip, uid)` จึงใช้ค่า sentinel ที่ไม่ใช่ uid จริงได้ เช่น ค่าสูงสุดของ unsigned แต่เป็นการใช้ค่าพิเศษที่ไม่ชัดเจน

- **แยกตารางใหม่ `%system_ratelimit%`** สำหรับ access limit ไม่ใช้ `%user_attempts%` และไม่กระทบ login rate limit

- ใช้ค่าเกณฑ์เดิมของ `system.rateAccessLimit` คือ `maxAccessTimes: 60` และ `waitSeconds: 60` ตาม [conf.core.json](/Users/httpdocs/cms/seti4.00/core/assets/conf/conf.core.json)

- เมื่อถูก block ตอบกลับดังนี้
  - page load: HTTP 429 พร้อมเนื้อหาจาก [rate_limit.html](/Users/httpdocs/cms/seti4.00/core/assets/template/rate_limit.html)
  - API/AJAX: HTTP 429 ผ่าน `apiError()`

## ข้อสังเกตเรื่อง template

- [rate_limit.html](/Users/httpdocs/cms/seti4.00/core/assets/template/rate_limit.html) ไม่มีตัวแปรแสดงเวลาที่เหลือ (ส่วน `{{ .Message }}` อยู่ในคอมเมนต์)

## ตัวเลือกการต่อเวลา block

- ต้องการให้กำหนดได้ 2 แบบ: ต่อเวลา block หรือไม่ต่อ
- ใน [conf.core.json](/Users/httpdocs/cms/seti4.00/core/assets/conf/conf.core.json) มีคีย์ `waitAfterBlock` ค่า `"reset"` และหมายเหตุ `reset,extend` อยู่แล้ว
- ข้อสังเกต: ชื่อ `waitAfterBlock` และค่า `reset` ไม่สื่อความหมายชัด (ฟังดูเหมือนระยะเวลารอ)
- ข้อเสนอแนะ: ใช้ boolean `extendBlockOnRequest` ค่าเริ่มต้น `false` (ไม่ต่อ) ตาม ADR-012 ของ login เพื่อป้องกันการกลั่นแกล้งผู้ใช้ที่อยู่ NAT เดียวกัน และลดการเขียนฐานข้อมูลระหว่างถูกโจมตี

- **ใช้ boolean `extendBlockOnRequest`** ค่าเริ่มต้น `false` ใน `system.rateAccessLimit` (แทน `waitAfterBlock` ที่เสนอไว้ก่อนหน้า)

- มี white list ของ IP ที่ยกเว้นจากการนับ
- ข้อเสนอแนะชื่อ config: `ipWhitelist` เป็น array ใน `system.rateAccessLimit` ค่าเริ่มต้น `[]` ให้สอดคล้องกับรูปแบบ `noLogCounterUrl` และ `createDistance` ที่เป็น array อยู่แล้ว

- **white list `ipWhitelist` ใช้เฉพาะ `rateAccessLimit`** ไม่ใช้กับ `rateLoginLimit`

- ข้อเท็จจริงเรื่อง Cloudflare: เมื่ออยู่หลัง Cloudflare `REMOTE_ADDR` คือ IP ของ edge server ของ Cloudflare ที่เชื่อมต่อกับ origin ไม่ใช่ IP ของผู้ใช้ ค่านี้มีจำนวนจำกัดและผู้ใช้หลายคนจะใช้ร่วมกัน จึงอาจบล็อกผู้ใช้จำนวนมากพร้อมกัน
- IP จริงของผู้ใช้อยู่ใน header `CF-Connecting-IP` ซึ่งควรอ่านเฉพาะเมื่อคำขอมาจาก IP ของ Cloudflare เท่านั้น เพราะ header นี้ปลอมได้หากเข้า origin ตรง

- **ระบุ IP จาก `REMOTE_ADDR` อย่างเดียว** เหมือน ADR-005 ของ login (ไม่อ่าน `CF-Connecting-IP`)

- ข้อเท็จจริงเรื่อง GC: `Session::gc()` ใน [class.common.php](/Users/httpdocs/cms/seti4.00/core/lib/class.common.php) ลบ `%session%` ที่หมดอายุ PHP เรียก gc ตามความน่าจะเป็นของ `session.gc_probability` / `session.gc_divisor` (ค่า divisor เริ่มต้นคือ 100 จึงประมาณ 1% ของ request ที่เริ่ม session) จึงไม่ต้องตั้ง cron
- ทางเลือกที่ไม่ต้องตั้ง cron: (1) เพิ่มคำสั่งลบแถว `%system_ratelimit%` ที่หมดอายุใน `Session::gc()` (2) ทำการลบแบบสุ่มภายใน `rateLimit()` ตามความน่าจะเป็น

- **ลบแถวหมดอายุแบบสุ่มภายใน rate limit** ไม่ผูกกับ session handler และไม่ต้องตั้ง cron

- **ลบฟังก์ชัน `rateLimit()` เดิม** ใน [class.core.function.php](/Users/httpdocs/cms/seti4.00/core/lib/class.core.function.php) และเรียกใช้ใหม่ผ่านการนับใน DB

## ตัวเลือกอัลกอริทึมการนับ

- **Fixed window:** เริ่มนับจาก request แรก รีเซ็ตเมื่อครบช่วง ใช้แถวเดียวต่อ IP เขียนน้อย แต่ยอมให้ยิงได้ประมาณ 2 เท่าข้ามรอยต่อช่วง
- **Sliding window log:** เก็บเวลาของทุก request ในช่วง แม่นที่สุด แต่เขียนและเก็บข้อมูลมาก
- **Sliding window counter:** ประมาณจากช่วงก่อนหน้าและช่วงปัจจุบันถ่วงน้ำหนัก ใช้แถวเดียว แม่นพอและเขียนน้อย แต่ซับซ้อนกว่า fixed window
- **Token bucket:** เติม token ตามอัตราคงที่ อนุญาต burst ได้ถึงความจุ เหมาะกับการควบคุมอัตราเฉลี่ย

- **ใช้ Sliding window counter** ตามที่ผู้ใช้เลือก

- **แยกเป็น `blockSeconds`** ใน `rateAccessLimit`

- **ยืนยัน `blockSeconds: 300`** และเพิ่มใน config แล้ว

## ผลตรวจค้างข้อ (หลังสรุป)

- ตำแหน่งเช็ค: `rateLimit()` ใน [class.core.init.php](/Users/httpdocs/cms/seti4.00/core/lib/class.core.init.php:447) รันก่อน `UserModel::checkLogin()` จึงต้องย้ายไปหลัง login state เพื่อข้าม logged-in user
- การตั้งตาราง: ใช้รูปแบบเดียวกับ `%user_attempts%` คือเพิ่มใน [4.50.php](/Users/httpdocs/cms/seti4.00/core/upgrade/4.50.php) (หรือ upgrade ใหม่) และ [page.admin.install.php](/Users/httpdocs/cms/seti4.00/core/modules/admin/page.admin.install.php)
- ยังไม่ได้ตัดสิน: `checkLogin()` จัดการ sign-in POST และ die เป็น JSON เอง ถ้าเช็คหลัง `checkLogin()` คำขอ login จะไม่ถูกนับ

## การตรวจ login ก่อนนับ (ผู้ใช้ตัดสิน)

- ต้องการตรวจ access limit **ก่อน** การเข้าถึงฐานข้อมูล และข้ามถ้ามี login อยู่
- ข้อเท็จจริง: login state เก็บใน `%cache%` ผ่านคุกกี้ `cfg('cookie.id')` และ `cfg('cookie.u')` ใน [model.user.php](/Users/httpdocs/cms/seti4.00/core/model/model.user.php:920) การตรวจจริงต้องอ่าน DB
- ความเสี่ยง: หากข้ามจากการมีคุกกี้อย่างเดียว ผู้โจมตีส่งคุกกี้ปลอมเพื่อหลบ access limit ได้
- **เลือก (ข):** ตรวจความถูกต้องใน `%cache%` ก่อนนับ ไม่มีคุกกี้ก็ไม่แตะ DB สำหรับ rate limit และผลตรวจใช้ซ้ำกับ `checkLogin()` ได้
- ข้อจำกัด: การนับ anonymous ยังเขียน DB ทุก request ตามการออกแบบ `%system_ratelimit%` ไม่ได้ลดลง
- ข้อสังเกต: `Authorization` header และพารามิเตอร์ `token` ก็ข้าม `checkLogin()` ได้ ต้องตัดสินใจแยก

- **คำขอที่มี `Authorization` header หรือ `token` ที่ถูกต้อง ข้าม access limit** ตรวจความถูกต้องใน `%cache%` เหมือนคุกกี้

- **sign-in POST จาก anonymous ถูกนับและบล็อกด้วย access limit** (การนับ login ที่ล้มเหลวยังทำโดย `rateLoginLimit`)

- **สร้างตาราง `%system_ratelimit%` ด้วยรูปแบบเดียวกับ `%user_attempts%`** (upgrade และ installer)

## ข้อเสนอโครงสร้างตาราง (รอยืนยัน)

- `ip` varchar(45) PRIMARY KEY
- `windowStart` int unsigned: เวลาเริ่มช่วงปัจจุบัน
- `currCount` int unsigned: จำนวนคำขอในช่วงปัจจุบัน
- `prevCount` int unsigned: จำนวนคำขอในช่วงก่อนหน้า
- `blockedUntil` int unsigned: เวลาที่ปลดบล็อก

- **ยืนยันโครงสร้างตาราง `%system_ratelimit%` ตามข้อเสนอ**

- **ความน่าจะเป็นการลบแถวหมดอายุแบบสุ่ม: 1 ใน 100** ของ request ที่นับ

## ข้อเสนอชื่อ config (รอยืนยัน)

- `cleanupDivisor: 100` ใน `system.rateAccessLimit` ใช้คำว่า divisor ตามศัพท์ของ `session.gc_divisor` ของ PHP ค่า 100 หมายถึงโอกาส 1 ใน 100

- **`cleanupDivisor: 100` อยู่ใน `rateAccessLimit`** แล้ว (ย้ายจาก `rateLoginLimit` แล้ว)

## การแสดงเวลาที่เหลือใน rate_limit.html

- ข้อดี: ผู้ใช้จริงรู้ว่าต้องรอนานเท่าไร ลดการกดซ้ำและการติดต่อผู้ดูแล
- ข้อเสีย: ต้องเพิ่มตัวแปรและการเชื่อมกับ template ผู้โจมตีรู้เวลาปลดบล็อกได้แน่นอน (ความเสี่ยงต่ำ เพราะ `blockSeconds` คงที่และไม่ต่อเวลา) และเมื่อ cache หน้า ข้อความอาจไม่ตรง
- ข้อเสนอแนะ: แสดงเป็นนาทีที่เหลือ (ปัดขึ้น) เพื่อลดความเสี่ยงและความซับซ้อน

- **แสดงเวลาที่เหลือเป็นนาทีที่ปัดขึ้น** ใน rate_limit.html

## สถานะ

- สัมภาษณ์ครบทุกประเด็นแล้ว สรุปการตัดสินใจเป็น ADR-001 ถึง ADR-019 ใน [ACCESSRATELIMIT-CONTEXT.md](./ACCESSRATELIMIT-CONTEXT.md)
- implement แล้ว ดูรายละเอียดใน [ACCESSRATELIMIT-CONTEXT.md](./ACCESSRATELIMIT-CONTEXT.md) ส่วน Implementation

สรุปการสัมภาษณ์ทั้งหมดอยู่ใน [ACCESSRATELIMIT-CONTEXT.md](./ACCESSRATELIMIT-CONTEXT.md) (Ubiquitous Language, ADR และ Open Items)

## ค่าเริ่มต้นที่เสนอ

- `blockSeconds: 300` (5 นาที) เหตุผล: เกิน 60 ครั้งต่อนาทีถือว่าผิดปกติ การบล็อกสั้นกว่า `waitIpSeconds` ของ login (900 วินาที) เพราะเป็นการเข้าเว็บทั่วไป และจำกัดผลกระทบต่อผู้ใช้ที่อยู่ NAT เดียวกันเมื่อไม่ต่อเวลา

## คำถามที่ยังค้างอยู่

- ยืนยันค่า `blockSeconds` เป็น 300 หรือกำหนดค่าอื่น
- ระบุ IP จาก `REMOTE_ADDR` เหมือน ADR-005 หรือไม่
