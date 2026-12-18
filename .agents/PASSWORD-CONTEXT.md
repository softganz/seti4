# Password Context

Scope: การสร้างผู้ใช้ใหม่, การเปลี่ยนรหัสผ่าน และการ sign in ใน [model.user.php](../model/model.user.php)

## Ubiquitous Language

- **Legacy password**: ค่าใน `users.password` ที่เข้ารหัสด้วย `sg_encrypt()` (XOR แบบกำหนดเอง ถอดกลับได้ด้วย `cfg('encrypt_key')`) ระบุได้จากการไม่ขึ้นต้นด้วย `$2y$` หรือ `$argon2id$`
- **Password hash**: ค่าที่ได้จาก `password_hash()` (one-way) เก็บใน `users.password` ขึ้นต้นด้วย `$2y$` (bcrypt) หรือ `$argon2id$`
- **passwordEncrypt**: config key `cfg('system')->passwordEncrypt` ค่าที่รองรับคือ `bcrypt` และ `Argon2id` ค่าเริ่มต้นคือ `Argon2id`
- **Rehash on sign-in**: แปลงรหัสผ่านเป็น hash ปัจจุบันหลัง sign in สำเร็จ เมื่อเป็น legacy password หรือ `password_needs_rehash()` คืน `true`
- **Fail closed**: ปฏิเสธการสร้างหรือเปลี่ยนรหัสผ่านเมื่ออัลกอริทึมที่ config ระบุใช้ไม่ได้ในเซิร์ฟเวอร์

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

Consequences: ไม่ต้องเปลี่ยน schema ความยาว 255 รองรับทั้ง bcrypt (60 ตัวอักษร) และ Argon2id (ประมาณ 97 ตัวอักษร)

## ADR-004: Fail closed เมื่ออัลกอริทึมไม่รองรับ

Status: Accepted

Decision: ถ้า `passwordEncrypt` เป็น `Argon2id` แต่ `password_algos()` ไม่มี `argon2id` ให้ error และไม่สร้างหรือเปลี่ยนรหัสผ่าน ไม่ fallback เป็น bcrypt

Consequences: ต้องตรวจ production ให้รองรับ Argon2id ก่อน deploy

## ADR-005: คง legacy decrypt ไว้จนกว่าจะแปลงครบ

Status: Accepted

Context: ผู้ใช้เดิมยังมีรหัสผ่านแบบ `sg_encrypt()` และต้องใช้ `sg_decrypt()` เพื่อตรวจรหัสครั้งแรก

Decision: คง `sg_encrypt()` และ `sg_decrypt()` ไว้จนกว่าจะไม่มี legacy password เหลืออยู่ในฐานข้อมูล จากนั้นลบ `sg_decrypt()` ออก

Consequences: ก่อนลบต้องตรวจว่าไม่มีแถวที่ไม่ขึ้นต้นด้วย `$2y$` หรือ `$argon2id$` เหลืออยู่
