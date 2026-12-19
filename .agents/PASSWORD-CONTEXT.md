# Password Context

Scope: การสร้างผู้ใช้ใหม่, การเปลี่ยนรหัสผ่าน และการ sign in ใน [model.user.php](../model/model.user.php)

## Ubiquitous Language

- **Legacy password**: ค่าใน `users.password` ที่เข้ารหัสด้วย `sg_encrypt()` (XOR แบบกำหนดเอง ถอดกลับได้ด้วย `cfg('encrypt_key')`) ระบุได้จากการไม่ขึ้นต้นด้วย `$2y$` หรือ `$argon2id$`
- **Password hash**: ค่าที่ได้จาก `password_hash()` (one-way) เก็บใน `users.password` ขึ้นต้นด้วย `$2y$` (bcrypt) หรือ `$argon2id$`
- **passwordEncrypt**: config key `cfg('system')->passwordEncrypt` ค่าที่รองรับคือ `bcrypt` และ `Argon2id` ค่าเริ่มต้นคือ `Argon2id`
- **Rehash on sign-in**: แปลงรหัสผ่านเป็น hash ปัจจุบันหลัง sign in สำเร็จ เมื่อเป็น legacy password หรือ `password_needs_rehash()` คืน `true`
- **Fail closed**: ปฏิเสธการสร้างหรือเปลี่ยนรหัสผ่านเมื่ออัลกอริทึมที่ config ระบุใช้ไม่ได้ในเซิร์ฟเวอร์
- **Pepper**: รหัสลับส่วนกลางของเซิร์ฟเวอร์ ใช้ผสมกับรหัสผ่านด้วย HMAC-SHA256 ก่อนส่งเข้า `password_hash()` เก็บใน config file (`cfg('system')->passwordPeppers`) ไม่เก็บในฐานข้อมูล
- **Pepper version**: เลขเวอร์ชันของ pepper ที่ใช้สร้าง hash เก็บเป็น prefix `$pvN$` หน้า hash ใน `users.password` เช่น `$pv1$$argon2id$...` ค่าที่ไม่มี prefix คือ version 0 (ก่อนนำ pepper มาใช้)
- **Pepper rehash**: แปลง hash เป็น pepper version ปัจจุบันหลัง sign in สำเร็จ เมื่อ version ไม่ตรงกับ `cfg('system')->passwordPepperVersion`

## ADR-001: ใช้ one-way hash แทนการเข้ารหัสแบบถอดกลับได้

Status: Accepted

Context: `sg_encrypt()` เป็น XOR แบบกำหนดเองและใช้ key จาก config ผู้ที่มี key สามารถกู้รหัสผ่านเดิมได้ทั้งหมด

Decision: รหัสผ่านใหม่ใช้ `password_hash()` และตรวจด้วย `password_verify()`

Consequences: ระบบไม่สามารถดึงรหัสผ่านเดิมได้อีก ฟีเจอร์ที่ต้องแสดงหรือส่งรหัสผ่านเดิมต้องใช้การรีเซ็ตแทน

## ADR-002: เลือกอัลกอริทึมจาก config โดยค่าเริ่มต้นเป็น Argon2id

Status: Accepted

Decision: อ่านอัลกอริทึมจาก `cfg('system')->passwordEncrypt` รองรับ `bcrypt` และ `Argon2id` ค่าเริ่มต้นคือ `Argon2id`

Consequences: `password_verify()` ตรวจได้ทั้งสองแบบจาก prefix ของ hash เมื่อเปลี่ยนอัลกอริทึมใน config ผู้ใช้จะถูก rehash ตอน sign in ผ่าน `password_needs_rehash()`

## ADR-003: เก็บ hash ในฟิลด์ `password` เดิม

Status: Accepted

Decision: ใช้คอลัมน์ `password` (`varchar(255)`) เดิม ไม่แยกตาราง

Consequences: ไม่ต้องเปลี่ยน schema ความยาว 255 รองรับทั้ง bcrypt (60 ตัวอักษร) และ Argon2id (ประมาณ 97 ตัวอักษร) รวม prefix `$pvN$` แล้วยังอยู่ในความยาวนี้

## ADR-004: Fail closed เมื่ออัลกอริทึมไม่รองรับ

Status: Accepted

Decision: ถ้า `passwordEncrypt` เป็น `Argon2id` แต่ `password_algos()` ไม่มี `argon2id` ให้ error และไม่สร้างหรือเปลี่ยนรหัสผ่าน ไม่ fallback เป็น bcrypt

Consequences: ต้องตรวจ production ให้รองรับ Argon2id ก่อน deploy

## ADR-005: คง legacy decrypt ไว้จนกว่าจะแปลงครบ

Status: Accepted

Context: ผู้ใช้เดิมยังมีรหัสผ่านแบบ `sg_encrypt()` และต้องใช้ `sg_decrypt()` เพื่อตรวจรหัสครั้งแรก

Decision: คง `sg_encrypt()` และ `sg_decrypt()` ไว้จนกว่าจะไม่มี legacy password เหลืออยู่ในฐานข้อมูล จากนั้นลบ `sg_decrypt()` ออก

Consequences: ก่อนลบต้องตรวจว่าไม่มีแถวที่ไม่ขึ้นต้นด้วย `$2y$` หรือ `$argon2id$` เหลืออยู่

## ADR-006: ผสม Pepper ก่อน hash

Status: Accepted

Context: หาก DB หลุด hash ที่ไม่มี secret ผสมสามารถนำไป crack แบบ offline ได้

Decision: ก่อน `password_hash()` ผสมรหัสผ่านด้วย `hash_hmac('sha256', $password, $pepper)` แล้ว `base64_encode()` (ผลลัพธ์ 44 ตัวอักษร ไม่ชนขีดจำกัด 72 ไบต์ของ bcrypt) ตรวจด้วย `password_verify()` ด้วยค่าเดียวกัน

Consequences: ถ้า `system.passwordPeppers[passwordPepperVersion]` ไม่มีค่า (null, ค่าว่าง หรือไม่มี key) ฟีเจอร์รหัสผ่านทั้งหมดใช้ไม่ได้ รวมถึง hash ที่ไม่มี prefix `UserModel::isPasswordEnabled()` คืน `false` และ:
- `signInProcess()` คืน `apiError(500)` และบันทึก log โดยไม่แตะฐานข้อมูล
- `hashPassword()`, `verifyPassword()` และ `updatePassword()` throw `RuntimeException` (ผู้เรียกที่ไม่ได้ try/catch จะหยุดและแสดง error)
- `create()` คืน error object เมื่อมีรหัสผ่านที่ต้องแฮช

ถ้า `passwordPepperVersion` ไม่มี secret รองรับ การสร้างหรือเปลี่ยนรหัสผ่านจะ error (fail closed) hash ที่ไม่มี prefix (version 0) จะถูก rehash ตอน sign in

## ADR-007: ไม่ใช้ `cfg('encrypt_key')` เป็น Pepper

Status: Accepted

Context: `cfg_db('encrypt_key', ...)` ถูกเขียนลงตาราง `%variable%` ในฐานข้อมูลเดียวกับ `users.password` หาก DB หลุด key นี้หลุดด้วย และยังใช้กับ `sg_decrypt()` ของรหัสเดิม

Decision: ใช้ `cfg('system')->passwordPeppers` ซึ่งเป็นค่าใน config file แยกจากฐานข้อมูลและแยกจาก `encrypt_key`

Consequences: ต้องตั้งค่า pepper ใน config file ก่อน deploy ห้าม commit ค่าจริงลง repo

## ADR-008: Key rotation ของ Pepper ด้วย prefix เวอร์ชัน

Status: Accepted

Context: ต้องเปลี่ยน pepper ได้เมื่อสงสัยว่ารั่วไหล โดยไม่บังคับให้ผู้ใช้เปลี่ยนรหัสผ่านทันที

Decision: เก็บ version ใน prefix `$pvN$` ของคอลัมน์ `password` เดิม แทนการเพิ่มคอลัมน์ `pepper_version` เพื่อไม่ต้องแก้ schema และ upgrade script เมื่อ `passwordPepperVersion` เป็น N ใหม่ ให้เก็บ pepper เวอร์ชันเก่าไว้ใน `passwordPeppers` จนกว่าผู้ใช้จะ sign in ครบ เมื่อตรวจผ่านด้วย version เก่า `passwordNeedsRehash()` คืน `true` และระบบ rehash ด้วย version ปัจจุบัน

Consequences: ก่อนลบ pepper เวอร์ชันเก่าต้องตรวจว่าไม่มีแถวที่ไม่ขึ้นต้นด้วย `$pvN$` ของเวอร์ชันนั้นเหลืออยู่ ผู้ใช้ที่ไม่ sign in จะยังใช้ pepper เก่า

## Config ที่ต้องตั้งค่า

```json
"system": {
	"passwordPepperVersion": 1,
	"passwordPeppers": { "1": "<random secret, อย่างน้อย 32 ตัวอักษร>" }
}
```

สร้างค่า secret ด้วย `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"` และเก็บในไฟล์ config ของเว็บไซต์ ห้ามเก็บในตาราง `%variable%` หรือใน repo
