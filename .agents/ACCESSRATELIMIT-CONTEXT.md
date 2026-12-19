# ACCESSRATELIMIT CONTEXT

บริบทการจำกัดการเข้าถึงเว็บของ Seti (core) สำหรับผู้ใช้ที่ยังไม่ได้ login: คำศัพท์และการตัดสินใจเชิงสถาปัตยกรรม

รายละเอียดการสัมภาษณ์อยู่ที่ [GRILL-WEB-RATELIMIT.md](./GRILL-WEB-RATELIMIT.md)

## Ubiquitous Language

| คำ                     | ความหมาย                                                                                                 |
| ---------------------- | -------------------------------------------------------------------------------------------------------- |
| Access request         | page load หรือ API call ที่วิ่งผ่าน framework ไม่รวม static, asset, JS/CSS                              |
| Anonymous user         | ผู้ใช้ที่ยังไม่ได้ login ซึ่งเป็นผู้ที่ถูกนับ access limit                                                 |
| Access limit          | การจำกัดจำนวน access request ต่อ IP ตาม `system.rateAccessLimit`                                         |
| `rateAccessLimit`      | หมวด config `system.rateAccessLimit`                                                                     |
| `maxAccessTimes`       | จำนวน access request สูงสุดต่อ IP ในช่วงเวลาหนึ่ง (ค่าเริ่มต้น 60)                                      |
| `waitSeconds`          | ความยาวช่วงนับของ access limit (ค่าเริ่มต้น 60 วินาที)                                                    |
| `blockSeconds`         | ระยะเวลาที่ IP ถูกบล็อกเมื่อเกินเกณฑ์ (ค่าเริ่มต้น 300 วินาที)                                           |
| `extendBlockOnRequest` | หากเป็น `true` คำขอที่เข้ามาระหว่างถูกบล็อกจะต่อเวลาบล็อก ค่าเริ่มต้น `false`                            |
| `ipWhitelist`          | รายการ IP ที่ยกเว้นจาก access limit (ไม่มีผลกับ login)                                                   |
| Sliding window counter | อัลกอริทึมที่ประมาณจำนวนคำขอจากช่วงก่อนหน้าและช่วงปัจจุบันแบบถ่วงน้ำหนัก                                  |
| Block                  | สถานะที่ IP ถูกปฏิเสธ access request ด้วย HTTP 429 จนกว่าจะหมด `blockSeconds`                           |
| `%system_ratelimit%`   | ตาราง DB ที่เก็บตัวนับ access limit แยกจาก `%user_attempts%`                                             |
| `rate_limit.html`      | template ที่แสดงเมื่อ page load ถูก block                                                                |

## Architecture Decision Records

### ADR-001: แทนที่การนับใน session ด้วยการนับใน DB

- **สถานะ:** Accepted
- **การตัดสินใจ:** การนับ access limit ย้ายจาก `$_SESSION` ไปที่ตาราง `%system_ratelimit%`
- **เหตุผล:** การนับใน session หลีกเลี่ยงได้ด้วยการลบ cookie (ดู ADR-001 ของ LOGINRATELIMIT)

### ADR-002: นับเฉพาะ page load และ API

- **สถานะ:** Accepted
- **การตัดสินใจ:** นับเฉพาะคำขอที่วิ่งผ่าน framework ส่วน static, asset, JS/CSS ที่ nginx หรือ `core->loadJS` ส่งตรงไม่นับ

### ADR-003: จำกัดเฉพาะ anonymous user

- **สถานะ:** Accepted
- **การตัดสินใจ:** ผู้ใช้ที่ login แล้วไม่เข้ากระบวนการ access limit

### ADR-004: block ระดับ IP

- **สถานะ:** Accepted
- **การตัดสินใจ:** นับและบล็อกต่อ IP โดยไม่แยก uid
- **ผลที่ตามมา:** ผู้ใช้ที่อยู่ NAT เดียวกันจะถูกบล็อกพร้อมกัน

### ADR-005: ระบุ IP จาก `REMOTE_ADDR`

- **สถานะ:** Accepted
- **การตัดสินใจ:** ใช้ `REMOTE_ADDR` ไม่อ่าน `CF-Connecting-IP` หรือ header ของ proxy
- **ผลที่ตามมา:** ถ้าเว็บอยู่หลัง Cloudflare หรือ reverse proxy การนับจะรวมผู้ใช้จำนวนมากไว้ที่ IP ของ proxy ต้องพิจารณาเมื่อ deploy

### ADR-006: ใช้ sliding window counter

- **สถานะ:** Accepted
- **การตัดสินใจ:** นับด้วย sliding window counter ซึ่งใช้แถวเดียวต่อ IP และแม่นกว่า fixed window

### ADR-007: เกินเกณฑ์ตอบ HTTP 429 และบล็อกตาม `blockSeconds`

- **สถานะ:** Accepted
- **การตัดสินใจ:** เมื่อเกิน `maxAccessTimes` ภายใน `waitSeconds` IP จะถูกบล็อกนาน `blockSeconds` และตอบ HTTP 429
- **ผลที่ตามมา:** ค่าเริ่มต้น `extendBlockOnRequest` เป็น `false` การบล็อกจะปลดเมื่อครบเวลาเดิม (ดู ADR-012 ของ LOGINRATELIMIT)

### ADR-008: การตอบกลับเมื่อถูก block

- **สถานะ:** Accepted
- **การตัดสินใจ:**
  - page load: HTTP 429 พร้อมเนื้อหาจาก `rate_limit.html`
  - API/AJAX: HTTP 429 ผ่าน `apiError()`

### ADR-009: ใช้ตาราง `%system_ratelimit%` แยกจาก `%user_attempts%`

- **สถานะ:** Accepted
- **การตัดสินใจ:** เก็บตัวนับ access limit ในตารางใหม่
- **เหตุผล:** `uid` ใน `%user_attempts%` เป็น `unsigned` จึงใช้ค่า `-1` ไม่ได้ และแถว `uid = 0` ของ login มีความหมายต่างกัน

### ADR-010: `ipWhitelist` ใช้เฉพาะ access limit

- **สถานะ:** Accepted
- **การตัดสินใจ:** IP ใน `ipWhitelist` ไม่ถูกนับเฉพาะ access limit ส่วน `rateLoginLimit` ไม่เกี่ยวข้อง

### ADR-011: ลบแถวหมดอายุแบบสุ่มภายใน rate limit

- **สถานะ:** Accepted
- **การตัดสินใจ:** `rateLimit` ลบแถวหมดอายุในตาราง `%system_ratelimit%` แบบสุ่มตามความน่าจะเป็น
- **เหตุผล:** ไม่ต้องตั้ง cron และไม่ผูกกับ session handler

### ADR-012: ลบ `rateLimit()` เดิมที่นับใน session

- **สถานะ:** Accepted
- **การตัดสินใจ:** ลบฟังก์ชัน `rateLimit()` ใน `class.core.function.php` และเปลี่ยนการเรียกที่ `class.core.init.php` ไปใช้การนับใน DB

### ADR-013: ตรวจ access limit ก่อนการเข้าถึง DB และข้าม logged-in

- **สถานะ:** Accepted
- **การตัดสินใจ:** ย้ายการเรียก access limit ไปก่อน `UserModel::checkLogin()` ใน `class.core.init.php` ตรวจ login ด้วยการอ่าน `%cache%` จากคุกกี้ `cfg('cookie.id')` และ `cfg('cookie.u')` เท่านั้น
- **เหตุผล:** ตรวจจากการมีคุกกี้อย่างเดียวหลบได้ด้วยคุกกี้ปลอม
- **ผลที่ตามมา:** คำขอที่ไม่มีคุกกี้ไม่แตะ DB ก่อนการนับ แต่การนับ anonymous ยังเขียน `%system_ratelimit%` ทุก request

### ADR-014: `Authorization` header และ `token` ที่ถูกต้องข้าม access limit

- **สถานะ:** Accepted
- **การตัดสินใจ:** ตรวจความถูกต้องใน `%cache%` เหมือนคุกกี้ ถ้าถูกต้องถือเป็น logged-in และข้าม access limit

### ADR-015: sign-in POST จาก anonymous อยู่ใน access limit

- **สถานะ:** Accepted
- **การตัดสินใจ:** คำขอ sign-in POST จาก anonymous ถูกนับและบล็อกด้วย access limit การนับ login ที่ล้มเหลวยังทำโดย `rateLoginLimit`

### ADR-016: สร้างตาราง `%system_ratelimit%` ผ่าน upgrade และ installer

- **สถานะ:** Accepted
- **การตัดสินใจ:** ใช้รูปแบบเดียวกับ `%user_attempts%` ใน [4.50.php](/Users/httpdocs/cms/seti4.00/core/upgrade/4.50.php) และ [page.admin.install.php](/Users/httpdocs/cms/seti4.00/core/modules/admin/page.admin.install.php)

### ADR-017: โครงสร้าง `%system_ratelimit%`

- **สถานะ:** Accepted
- **การตัดสินใจ:**
  - `ip` varchar(45) PRIMARY KEY
  - `windowStart` int unsigned
  - `currCount` int unsigned
  - `prevCount` int unsigned
  - `blockedUntil` int unsigned

### ADR-018: ลบแถวหมดอายุแบบสุ่มด้วย `cleanupDivisor`

- **สถานะ:** Accepted
- **การตัดสินใจ:** ตั้งค่า `system.rateAccessLimit.cleanupDivisor` เป็น `100` และลบแถวหมดอายุประมาณ 1 ใน 100 ของ request ที่นับ

### ADR-019: แสดงเวลาที่เหลือใน `rate_limit.html`

- **สถานะ:** Accepted
- **การตัดสินใจ:** แสดงจำนวนนาทีที่เหลือก่อนปลดบล็อก (ปัดขึ้น) ใน template

## Implementation

- `rateLimit()` ใน `lib/class.core.function.php` เขียนใหม่ และเรียกก่อน session และ login ใน `lib/class.core.init.php`
- `rateLimitExceeded()` ตอบ HTTP 429 (JSON สำหรับ AJAX/API, `rate_limit` template สำหรับ page load)
- `UserModel::isSignedIn()` ตรวจ login จาก `Authorization`, `token` หรือคุกกี้ โดยไม่มี side effect
- สร้างตาราง `%system_ratelimit%` ใน `upgrade/4.50.php` และ `modules/admin/page.admin.install.php` มี `KEY windowStart` เพิ่มเพื่อให้การลบแถวหมดอายุทำงานได้เร็ว

## Open Items

- ไม่มี (การ implement เสร็จแล้ว ทดสอบฟังก์ชันหลักด้วย harness ชั่วคราวแล้ว ยังไม่ได้ทดสอบกับฐานข้อมูลจริงและ browser)
- ข้อจำกัด: ถ้าการตรวจ `%cache%` ล้มเหลว (เช่นตารางยังไม่มี) ระบบจะปล่อยผ่าน (fail open)
- ข้อจำกัด: คำขอ logged-in ที่มีคุกกี้จะมีการอ่าน `%cache%` เพิ่มหนึ่งครั้งก่อน `checkLogin()`
