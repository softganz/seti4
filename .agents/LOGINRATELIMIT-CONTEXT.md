# LOGINRATELIMIT CONTEXT

บริบทการจำกัดการพยายาม sign in ของโปรเจกต์ Seti (core): คำศัพท์และการตัดสินใจเชิงสถาปัตยกรรม

## Ubiquitous Language

| คำ                          | ความหมาย                                                                                        |
| --------------------------- | ----------------------------------------------------------------------------------------------- |
| Sign in / Login             | การเข้าสู่ระบบด้วย username/email และ password ผ่าน `signInProcess()`                           |
| Failed login                | การ sign in ที่รหัสผ่านไม่ถูกต้อง หรือ username ที่ไม่มีอยู่ในระบบ                              |
| User tier                   | ระดับการนับต่อคู่ (IP, uid) ใช้ `maxLoginTimes` และ `waitSeconds`                               |
| IP tier                     | ระดับการนับต่อ IP ทั้งหมด ใช้ `maxIpTimes` และ `waitIpSeconds`                                  |
| Login block                 | สถานะที่ IP หรือคู่ (IP, uid) ถูกปฏิเสธการ sign in ชั่วคราวและตอบ HTTP 429                      |
| `rateLoginLimit`            | หมวด config `system.rateLoginLimit`                                                             |
| `maxLoginTimes`             | จำนวน failed login สูงสุดต่อ (IP, uid) ในช่วงเวลาหนึ่ง (ค่าเริ่มต้น 5)                          |
| `waitSeconds`               | ความยาวช่วงนับและระยะบล็อกของ user tier (ค่าเริ่มต้น 120 วินาที)                                |
| `maxIpTimes`                | จำนวน failed login สูงสุดต่อ IP ในช่วงเวลาหนึ่ง (ค่าเริ่มต้น 20)                                |
| `waitIpSeconds`             | ความยาวช่วงนับและระยะบล็อกของ IP tier (ค่าเริ่มต้น 120 วินาที)                                  |
| Fixed window                | การนับที่เริ่มจาก failed login ครั้งแรกของช่วง และรีเซ็ตเมื่อครบ wait ของ tier นั้น             |
| `rateAccessLimit` (general) | rate limit ทั่วไปของทุก request ใน `system.rateAccessLimit` ที่นับใน session ไม่เกี่ยวกับ login |
| Per-user counter            | ตัวนับต่อ user ในคอลัมน์ `tries`, `remote_ip`, `date_tries` ของตาราง `%users%`                  |

## Architecture Decision Records

### ADR-001: นับ failed login ใน DB ต่อ IP แทน session

- **สถานะ:** Accepted
- **บริบท:** การนับใน `$_SESSION` (ผ่าน `rateLimit()`) ถูกหลีกเลี่ยงได้ด้วยการลบ cookie หรือเปลี่ยน session
- **การตัดสินใจ:** เก็บตัวนับ login ในฐานข้อมูล ไม่ใช้ session

### ADR-002: ใช้ fixed window ที่เริ่มจาก failed login ครั้งแรก

- **สถานะ:** Accepted
- **การตัดสินใจ:** ทั้งสองระดับเริ่มนับเมื่อมี failed login ครั้งแรกภายในช่วง และเริ่มนับใหม่เมื่อครบช่วงของ tier นั้น

### ADR-003: เกินเกณฑ์ตอบ HTTP 429 และบล็อกชั่วคราว

- **สถานะ:** Accepted
- **การตัดสินใจ:** เมื่อระดับใดระดับหนึ่งครบเกณฑ์ จะปฏิเสธการ sign in ด้วย HTTP 429 ผ่าน `apiError()` จนกว่าจะหมด wait ของ tier นั้น แล้วปลดอัตโนมัติ
- **หมายเหตุ:** ตรวจก่อนการตรวจรหัสผ่าน และคำขอที่ถูกบล็อกไม่นับเพิ่ม

### ADR-004: login สำเร็จล้างเฉพาะแถว (IP, uid)

- **สถานะ:** Accepted (แก้ไขจากเดิมที่ล้างตัวนับ IP)
- **การตัดสินใจ:** เมื่อ sign in สำเร็จ ลบแถวของคู่ (IP, uid) เท่านั้น ตัวนับระดับ IP หมดอายุตาม `waitIpSeconds` เอง
- **เหตุผล:** ถ้าล้างตัวนับ IP ด้วย ผู้โจมตีที่มีบัญชีของตนเองบน IP เดียวกันจะรีเซ็ตตัวนับ IP ได้ทุกครั้งที่ login สำเร็จ

### ADR-005: ระบุ IP จาก `REMOTE_ADDR`

- **สถานะ:** Accepted
- **การตัดสินใจ:** ใช้ `REMOTE_ADDR` ไม่ใช้ `X-Forwarded-For`
- **ผลที่ตามมา:** ถ้าเว็บอยู่หลัง reverse proxy หรือ Cloudflare ทุกคนจะมี IP เดียวกัน ต้องพิจารณาเมื่อ deploy

### ADR-006: คงตัวนับต่อ user เดิมไว้

- **สถานะ:** Accepted
- **การตัดสินใจ:** ไม่แก้การเพิ่ม `tries`, `remote_ip`, `date_tries` ใน `%users%`

### ADR-007: สร้างตารางผ่าน upgrade และ installer

- **สถานะ:** Accepted
- **การตัดสินใจ:** เพิ่มตาราง `%user_attempts%` ในไฟล์ upgrade [4.50.php](/Users/httpdocs/cms/seti4.00/core/upgrade/4.50.php) และใน [page.admin.install.php](/Users/httpdocs/cms/seti4.00/core/modules/admin/page.admin.install.php)

### ADR-008: จำกัดสองระดับ (IP tier และ user tier)

- **สถานะ:** Accepted
- **การตัดสินใจ:** ระดับ IP ใช้ `maxIpTimes` และ `waitIpSeconds` ระดับ user ใช้ `maxLoginTimes` และ `waitSeconds` บล็อกเมื่อระดับใดระดับหนึ่งครบเกณฑ์
- **เหตุผล:** ป้องกันการเดาด้วยหลายชื่อผู้ใช้จาก IP เดียว และลดผลกระทบต่อผู้ใช้ที่อยู่หลัง NAT เดียวกัน

### ADR-009: username ที่ไม่มีอยู่ นับเฉพาะใน IP tier

- **สถานะ:** Accepted
- **การตัดสินใจ:** ความพยายามที่ใช้ username ที่ไม่มีอยู่ในระบบ นับเข้า IP tier แต่ไม่สร้างแถว user tier เพราะไม่มี uid
- **เหตุผล:** ป้องกันการไล่เดาชื่อผู้ใช้ และไม่ให้ตารางถูกเติมด้วยชื่อที่ไม่มีจริง

### ADR-012: ไม่ขยาย blockedUntil ระหว่างถูกบล็อก

- **สถานะ:** Accepted
- **การตัดสินใจ:** คำขอที่ถูกบล็อกไม่เขียนลงฐานข้อมูลและไม่ต่อ `blockedUntil` การบล็อกจะปลดเมื่อครบเวลาเดิม
- **เหตุผล:** การขยายทำให้ IP tier ถูกใช้กลั่นแกล้งผู้ใช้ที่อยู่ NAT เดียวกันได้ และเพิ่มการเขียนฐานข้อมูลระหว่างถูกโจมตี

### ADR-011: บัญชีที่ถูกปิดใช้งานนับเฉพาะ IP tier

- **สถานะ:** Accepted
- **การตัดสินใจ:** บัญชีที่สถานะไม่ใช่ enable นับเข้า IP tier เท่านั้น ไม่นับเข้า user tier
- **เหตุผล:** บัญชีเหล่านี้ login ไม่ได้อยู่แล้ว

### ADR-010: ใช้ uid แทน username ในตารางนับ

- **สถานะ:** Accepted
- **การตัดสินใจ:** คีย์ของ user tier คือ `uid` ส่วนแถว IP tier ใช้ `uid = 0`
- **ผลที่ตามมา:** การตรวจ user tier ต้องทำหลังค้นหาผู้ใช้จาก username แล้ว ส่วนการตรวจ IP tier ทำก่อนค้นหาผู้ใช้

## Open Items

- ไม่มี (ตัดสินใจครบแล้ว)
- ปรับโค้ดตาม ADR-004, ADR-008, ADR-009, ADR-010 และ ADR-011 แล้ว ยังไม่ได้ทดสอบกับฐานข้อมูลจริง
