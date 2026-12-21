# รายงานการพัฒนาระบบการประเมินความพร้อมในการจัดการภัยพิบัติ

> ขอบเขต: วิเคราะห์การออกแบบระบบจากโค้ดจริง 4 ไฟล์หลักและไฟล์ที่เกี่ยวข้อง — การเก็บข้อมูลแบบสอบถามภัยพิบัติ, การเชื่อมผลเข้าบันทึกในแผนงานกองทุน, การวิเคราะห์/สรุปผล และรายงานผลการวิเคราะห์
> วันที่วิเคราะห์: 2026-12-10 · ระบบทดสอบ: `http://localhost/hsmi/localfund.com/` (ต้อง login ก่อน จึงยังไม่ได้ทดสอบผ่านเบราว์เซอร์ — รายงานนี้อ้างอิงโค้ดเป็นหลัก)

---

## 1. ภาพรวมการออกแบบระบบ

ระบบประเมินความพร้อมในการจัดการภัยพิบัติเป็นส่วนหนึ่งของระบบแบบสอบถามสถานการณ์สุขภาพ (`HEALTHISSUE`) ของกองทุนหลักประกันสุขภาพท้องถิ่น แยกเป็น 3 ชั้นที่เชื่อมกันด้วยตารางสรุปกลาง `%project_issuesum%`:

```mermaid
flowchart LR
    A["1. เก็บข้อมูล<br/>แบบสอบถามภัยพิบัติ<br/>qt/{qtRef}/disaster"] --> B["ตารางสรุปกลาง<br/>project_issuesum<br/>orgId × budgetYear × planId × problemId"]
    B --> C["2. นำไปใช้ในแผนงาน<br/>บันทึกขนาดปัญหาในแผนสุขภาพ<br/>project/planning/{planningId}"]
    B --> D["3. รายงานสถานการณ์<br/>project/planning/situation<br/>กราฟ + ตารางรายพื้นที่/ปี"]
    B --> E["4. รายงานเปรียบเทียบ<br/>project/planning/disaster<br/>กราฟ + ตารางรายกองทุน/ปี"]
    A -.->|"อ่าน scores โดยตรง<br/>api/project/planning/qt/issue"| C
```

| ชั้น | หน้าที่ | ไฟล์หลัก |
|----|------|--------|
| เก็บข้อมูล | สร้างแบบสอบถาม, ป้อนคะแนน 0–10 รายตัวชี้วัด, แก้ไข/ล็อก/ลบ | [page.qt.issue.home.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/page.qt.issue.home.php), [page.qt.disaster.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/page.qt.disaster.php), [schema.qt.disaster.json](/Users/httpdocs/cms/seti4.00/modules/qt/assets/schema.qt.disaster.json) |
| วิเคราะห์ | แปลงคะแนนดิบในแบบสอบถาม → ค่าสรุปต่อตัวชี้วัด/กองทุน/ปี ลง `project_issuesum` | [model.project.health.issue.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/model/model.project.health.issue.php) (`dataDisaster()`, `updateDisasterSummary()`) |
| นำไปใช้ในแผนงาน | ดึงคะแนนไปบันทึกเป็นขนาดปัญหาในแผนงาน และเทียบเป้าหมาย | [page.project.fund.planning.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/fund/page.project.fund.planning.php), [project.planning.js](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/js/project.planning.js) |
| รายงานผล | สรุปข้ามกองทุน/ปี เป็นกราฟแท่ง + ตาราง | [page.project.planning.disaster.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/page.project.planning.disaster.php), [api.project.planning.disaster.summary.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/api/api.project.planning.disaster.summary.php) |

แนวคิดการออกแบบที่สำคัญ: **แบบสอบถามเป็นแหล่งข้อมูลดิบเพียงแหล่งเดียว** ส่วน `%project_issuesum%` เป็นตารางสรุปที่สร้างซ้ำได้ (rebuild ได้จากแบบสอบถามเสมอ) ทำให้ทั้งหน้าแผนงานและหน้ารายงานอ่านจากแหล่งเดียวกัน ไม่ต้องคำนวณซ้ำจากข้อมูลดิบทุกครั้ง

---

## 2. แนวทางการเก็บข้อมูล

อ้างอิง: [page.qt.issue.home.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/page.qt.issue.home.php) (หน้ารายการ) และ [page.qt.disaster.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/page.qt.disaster.php) (หน้าป้อนข้อมูล)

### 2.1 รายการตัวชี้วัด

ตัวชี้วัดภัยพิบัติใช้กรอบวิเคราะห์ 3 มิติ คูณกันได้ **27 ตัวชี้วัด** (3 พื้นที่ × 3 ระยะ × 3 ระบบ) แต่ละตัวชี้วัดให้คะแนนความพร้อม 0–10 พร้อมหมายเหตุ/บทเรียน:

- **พื้นที่ (ต้นน้ำ / กลางน้ำ / ปลายน้ำ)** — ครอบคลุมวงจรน้ำตั้งแต่พื้นที่รับน้ำ/ต้นทาง, พื้นที่ทางผ่าน/โครงสร้างหลัก, ถึงพื้นที่ปลายทาง/พื้นที่อยู่อาศัย
- **ระยะ (ก่อนเกิดภัย / ขณะเกิดภัย / หลังเกิดภัย)** — ครอบคลุมวงจรการจัดการภัยพิบัติ
- **ระบบ (Hardware / Software / Peopleware)** — โครงสร้าง-อุปกรณ์ / ข้อมูล-ระบบ / คน-การปฏิบัติ

รายการตัวชี้วัดทั้งหมด (จาก [schema.qt.disaster.json](/Users/httpdocs/cms/seti4.00/modules/qt/assets/schema.qt.disaster.json)):

| พื้นที่ | ระยะ | Hardware | Software | Peopleware |
|---|---|---|---|---|
| ต้นน้ำ | ก่อนเกิดภัย | มีโครงสร้าง/มาตรการลดความเสี่ยงก่อนเกิดภัย (ฝาย แหล่งหน่วงน้ำ ทางระบายน้ำ การดูแลพื้นที่รับน้ำ) | มีข้อมูล แผนที่ หรือระบบเฝ้าระวังพื้นที่ต้นน้ำ | ชุมชนและเจ้าหน้าที่เตรียมพร้อม เฝ้าระวัง และเข้าใจบทบาท |
| ต้นน้ำ | ขณะเกิดภัย | โครงสร้าง/อุปกรณ์ต้นน้ำใช้งานได้จริงเมื่อเกิดภัย | มีข้อมูลสถานการณ์สด/ใช้ข้อมูลช่วยตัดสินใจระหว่างเกิดภัย | มีคนรับผิดชอบ สื่อสาร แจ้งเตือน ประสานงานได้ดี |
| ต้นน้ำ | หลังเกิดภัย | ตรวจสอบ ซ่อมแซม ฟื้นฟูโครงสร้างต้นน้ำ | เก็บข้อมูล บันทึกบทเรียน สรุปสถานการณ์ต้นน้ำ | ถอดบทเรียน สื่อสารชุมชน พัฒนาความพร้อมหลังเหตุการณ์ |
| กลางน้ำ | ก่อนเกิดภัย | ความพร้อมคลอง ทางน้ำ ประตูน้ำ เครื่องสูบ โครงสร้างสำคัญ | มีข้อมูลจุดเสี่ยง แผนที่ ระบบติดตามสถานการณ์ | เจ้าหน้าที่และชุมชนเข้าใจแผนรับมือและบทบาท |
| กลางน้ำ | ขณะเกิดภัย | โครงสร้าง/อุปกรณ์กลางน้ำทำงานได้จริง | มีระบบติดตาม วิเคราะห์ ช่วยตัดสินใจ | สั่งการ ประสานงาน ปฏิบัติการทันเวลา |
| กลางน้ำ | หลังเกิดภัย | ฟื้นฟู ซ่อมแซม ปรับปรุงโครงสร้าง | สรุปข้อมูลความเสียหายและบทเรียน | ทบทวนร่วมกัน นำบทเรียนไปปรับปรุง |
| ปลายน้ำ | ก่อนเกิดภัย | ความพร้อมพื้นที่รับน้ำ พื้นที่อพยพ โครงสร้างสำคัญ | มีข้อมูลบ้านเสี่ยง จุดอพยพ แผนที่ความเสี่ยง | ชุมชนรู้วิธีเตรียมตัวและช่องทางรับข้อมูล |
| ปลายน้ำ | ขณะเกิดภัย | สิ่งอำนวยความปลอดภัย/อุปกรณ์พร้อมใช้ | มีข้อมูลเตือนภัย ระดับน้ำ ที่เข้าถึงประชาชนจริง | อพยพ ช่วยเหลือ ดูแลกลุ่มเปราะบาง |
| ปลายน้ำ | หลังเกิดภัย | ฟื้นฟูบ้านเรือน ถนน สาธารณูปโภค | บันทึกความเสียหาย สรุปผล ใช้วางแผนต่อ | เยียวยา ฟื้นฟู ถอดบทเรียนร่วมกับประชาชน |

นอกจากนี้ยังมีข้อมูลทั่วไปของหน่วยงาน: ชื่อหน่วยงาน, ประเภทหน่วยงาน, ชื่อผู้ประเมิน, ตำแหน่ง, รอบประเมิน (1–5), วันที่ประเมิน, หมายเหตุทั่วไป

**การออกแบบตัวชี้วัดให้ผูกกับระบบโดยตรง:** ชื่อตัวชี้วัดในตาราง `%tag%` (กลุ่ม `project:problem:24`) ใช้รูปแบบ `พื้นที่|ระยะ|ระบบ-ชื่อสถานการณ์` เช่น `ต้นน้ำ|ก่อนเกิดภัย|Hardware-หน่วยงานมีโครงสร้าง...` ทำให้โค้ดแยกมิติได้ด้วยการ split ด้วย `|` และ `-` โดยไม่ต้องมีตารางนิยามตัวชี้วัดแยก — เพิ่มตัวชี้วัดใหม่ได้เพียงเพิ่มแถวใน `%tag%` และเพิ่มข้อคำถามใน schema ให้ตรงกัน

### 2.2 รูปแบบการเก็บข้อมูล

| ประเด็น | การออกแบบ |
|---|---|
| หน่วยการเก็บ | **1 กองทุน : 1 แบบสอบถาม : 1 ปี** — แบบภัยพิบัติ (`HEALTHISSUE-DISASTER`) และแบบชุมชน (`HEALTHISSUE-COMMUNE`) เป็น `singleCollectQt` คือเก็บได้ฉบับเดียวต่อกองทุนต่อปี ต่างจากแบบบุคคล/ครอบครัวที่เก็บหลายฉบับแล้วหาค่าเฉลี่ย |
| ผู้เก็บ | เจ้าหน้าที่กองทุนที่มีสิทธิ์ ADMIN / TRAINER / OFFICER ของกองทุนนั้น (กรองรายชื่อกองทุนที่เลือกได้จาก `OrgModel::officerOfUser()`) |
| โครงสร้างข้อมูลดิบ | เก็บในคอลัมน์ `data` (JSON) ของ `%qtmast%` รูปแบบ `scores.{พื้นที่\|ระยะ\|ระบบ} = {score, note}` เช่น `scores.ต้นน้ำ\|ก่อนเกิดภัย\|Hardware.score` — ไม่ใช้ตาราง `%qttran%` แบบข้อ-คำตอบเหมือนแบบสอบถามสุขภาพอื่น |
| นิยามแบบฟอร์ม | ไฟล์ [schema.qt.disaster.json](/Users/httpdocs/cms/seti4.00/modules/qt/assets/schema.qt.disaster.json) (JSONC มีคอมเมนต์) โหลดผ่าน `SchemaModel::get('qt:schema.qt.disaster.json')` แล้วเติมค่าปัจจุบันด้วย `SchemaModel::addValue()` |
| คะแนน | ตัวเลข 0–10 (`min: 0, max: 10`) ต่อตัวชี้วัด พร้อมช่องหมายเหตุ/บทเรียน (textarea) คู่กันทุกข้อ |
| การระบุตัวตนข้อมูล | `qtRef` (เลขแบบสอบถาม), `orgId`, `qtYear`, `qtDate`, `collectname`, `uid` ผู้บันทึก |

### 2.3 แนวทางการเก็บข้อมูล

ลำดับการทำงานตั้งแต่สร้างจนปิดแบบสอบถาม:

```mermaid
flowchart TD
    A["หน้ารายการ qt/issue<br/>กรอง ประเภท=ภัยพิบัติ / ปี / กองทุน"] --> B["เพิ่มแบบสอบถาม<br/>qt/issue/new → เลือกกองทุน"]
    B --> C["สร้าง master<br/>api/qt/disaster/create<br/>qtmast qtForm=HEALTHISSUE-DISASTER"]
    C --> D["ป้อนคะแนน 27 ตัวชี้วัด<br/>qt/{qtRef}/disaster]
    D --> E["บันทึกทีละช่อง<br/>api/qt/{qtRef}/update..field"]
    E --> F["คำนวณสรุปทันที<br/>save.disaster.value → project_issuesum"]
    F --> G{"ล็อกแบบสอบถาม?"}
    G -->|"ล็อก (qtStatus=_LOCK)"| H["อ่านอย่างเดียว แก้ไขไม่ได้"]
    G -->|"ยังไม่ล็อก"| D
```

1. **หน้ารายการ** ([page.qt.issue.home.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/page.qt.issue.home.php)): แสดงแบบสอบถามทุกประเภทภายใต้ `HEALTHISSUE-%` กรองด้วยประเภท (บุคคล/ครอบครัว/ชุมชน/ภัยพิบัติ), ปีงบประมาณ, กองทุน และค้นหาด้วยหมายเลขแบบสอบถาม แสดงสรุปจำนวนแบบสอบถามแยกตามประเภท และรายการแบบการ์ด/ตารางพร้อมสถานะล็อก
2. **การป้องกันการเก็บซ้ำ:** ถ้ากองทุนมีแบบภัยพิบัติในปีนั้นแล้ว ตัวเลือกกองทุนจะถูก disable พร้อมข้อความ "(บันทึกแบบสอบถามแล้ว)" ผ่าน `alreadyCommuneQt()` ใน [page.qt.issue.form.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/page.qt.issue.form.php)
3. **สิทธิ์การเข้าถึง:** ผู้ใช้ทั่วไปเห็นเฉพาะแบบของตนเอง/กองทุนที่ตนเป็นเจ้าหน้าที่ (`org_officer`) ยกเว้นผู้ดูแลระบบ (`is_admin()`) และผู้ดูแลแบบสอบถาม (`qtAdmin`) — ตรวจใน `getData()` ของหน้ารายการและ `QtRightModel` ในหน้าแบบสอบถาม

### 2.4 การป้อนข้อมูล

- หน้าแบบสอบถามภัยพิบัติ [page.qt.disaster.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/page.qt.disaster.php) ใช้ widget `InlineEdit` เรนเดอร์จาก schema JSON โดยตรง: ส่วนข้อมูลหน่วยงาน → ต้นน้ำ/กลางน้ำ/ปลายน้ำ → ในแต่ละพื้นที่แบ่ง ก่อน/ขณะ/หลังเกิดภัย → Hardware/Software/Peopleware
- **บันทึกทีละช่อง (inline save):** ทุกช่องที่แก้ไขจะ POST ไป `api/qt/{qtRef}/update..field` ทันที ไม่ต้องกดบันทึกทั้งฟอร์ม ลดความเสี่ยงข้อมูลหายเมื่อปิดหน้า
- หลังบันทึกแต่ละช่อง ระบบเรียก `calculateDisasterSummary()` → `api/qt/issue/info/{qtRef}/save.disaster.value` เพื่อคำนวณค่าสรุปลง `%project_issuesum%` ทันที (ดูข้อ 3)
- มีปุ่มพิมพ์ (window.print) สำหรับพิมพ์แบบประเมิน และปุ่มกลับสู่รายการ

### 2.5 การแก้ไขข้อมูล

| กรณี | กลไก |
|---|---|
| แก้ไขคะแนน/หมายเหตุ | แก้ในช่องเดิมได้เลย (inline) ตราบใดที่ยังไม่ล็อกและมีสิทธิ์ `editable` — ค่าสรุปใน `%project_issuesum%` ถูกคำนวณใหม่ทุกครั้งที่บันทึก (upsert) |
| ล็อกแบบสอบถาม | ปุ่มล็อก/ปลดล็อก (`api/qt/{qtRef}/info..lock`) เปลี่ยน `qtStatus` เป็น `_LOCK` — เมื่อล็อกแล้ว `right->edit` เป็นเท็จ แก้ไขไม่ได้ (แสดงไอคอนกุญแจในหน้ารายการ) |
| ลบแบบสอบถาม | ปุ่มลบ (`api/qt/{qtRef}/info..delete`) พร้อมยืนยัน ลบได้เฉพาะเมื่อไม่ถูกล็อก — **ข้อสังเกต:** การลบ master ไม่ได้ลบแถวสรุปใน `%project_issuesum%` อัตโนมัติ ควรลบแถวสรุปของ `orgId+ปี+planId=24` ควบคู่กัน |
| สิทธิ์แก้ไข | เจ้าของแบบสอบถาม, ADMIN/TRAINER ของกองทุนเจ้าของแบบ, หรือผู้ดูแลระบบ (`ProjectHealthIssueModel::right()` / `QtRightModel`) |

### 2.6 การนำมาใช้ในการบันทึกผลการประเมินในแผนงาน

คะแนนจากแบบสอบถามถูกนำไปใช้ 2 ทาง:

1. **บันทึกเป็นขนาดปัญหาในแผนสุขภาพของกองทุน** — ในหน้าแผนงาน ([page.project.fund.planning.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/fund/page.project.fund.planning.php)) แผนงานภัยพิบัติ (`planId = 24`) ของแต่ละปีงบประมาณผูกกับ `issueId` เมื่อเปิดแผนงาน ระบบดึงคะแนนแบบสอบถามปีนั้นมาแสดงในช่องขนาดปัญหา ([project.planning.js](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/js/project.planning.js) ฟังก์ชัน `showDisasterProblemValue()` / `updateProblemFromQt()`) โดยจับคู่ตัวชี้วัดจากข้อความสถานการณ์ (ส่วนก่อน `-`) กับคีย์ใน `scores` แล้วบันทึกค่าลงรายการปัญหา (`problem.save.value`) พร้อมตรวจความสอดคล้องกับเป้าหมาย (วัตถุประสงค์ "เพื่อเพิ่ม/เพื่อลด" ต้องตั้งเป้าหมายสูง/ต่ำกว่าขนาดปัญหาอย่างเหมาะสม — `planningCheckObjectSizeError()`)
2. **เป็นข้อมูลสรุปกลางสำหรับรายงาน** — คะแนนทุกตัวชี้วัดถูกเขียนลง `%project_issuesum%` (ดูข้อ 3) ให้หน้ารายงานภัยพิบัติและรายงานสถานการณ์ทั่วไปอ่านต่อ

> หมายเหตุการออกแบบ: หน้าแผนงานอ่านคะแนนจากแบบสอบถามโดยตรงผ่าน `api/project/planning/qt/issue/{orgId}?year=` (ฟิลด์ `disaster.scores`) ส่วนหน้ารายงานอ่านจาก `%project_issuesum%` — ทั้งสองทางมาจากข้อมูลดิบชุดเดียวกัน จึงให้ค่าตรงกัน

---

## 3. แนวทางการวิเคราะห์

อ้างอิง: [page.project.fund.planning.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/fund/page.project.fund.planning.php) (บริบทแผนงาน) และ [model.project.health.issue.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/model/model.project.health.issue.php)

### 3.1 หลักการวิเคราะห์

การวิเคราะห์แบ่งเป็น 2 ระดับ:

1. **ระดับตัวชี้วัด (ภายในกองทุน):** คะแนนดิบ 0–10 รายตัวชี้วัดจากแบบสอบถาม คือ "ระดับความพร้อม" ของมิติย่อยนั้น ๆ ไม่มีการถ่วงน้ำหนัก — ทุกตัวชี้วัดมีน้ำหนักเท่ากัน การตีความใช้การเปรียบเทียบข้ามมิติ (พื้นที่ × ระยะ × ระบบ) เพื่อหาจุดอ่อน เช่น Hardware ต่ำแต่ Peopleware สูง แปลว่าขาดโครงสร้างแต่คนพร้อม
2. **ระดับสรุป (ข้ามกองทุน/ปี):** คะแนนถูกแปลงเป็นแถวสรุปใน `%project_issuesum%` ด้วยคีย์ `(orgId, budgetYear, planId=24, problemId)` แล้วจึงนำไปรวมกลุ่ม/เปรียบเทียบในรายงาน

### 3.2 กระบวนการแปลงข้อมูล (ETL ขนาดเล็ก)

```mermaid
flowchart TD
    A["%qtmast%.data (JSON)<br/>scores.{พื้นที่|ระยะ|ระบบ}.score"] --> B["dataDisaster()<br/>อ่านแบบภัยพิบัติของกองทุน/ปี"]
    B --> C["updateDisasterSummary()<br/>จับคู่ problemId จาก %tag%<br/>project:problem:24"]
    C --> D["INSERT ... ON DUPLICATE KEY UPDATE<br/>%project_issuesum%"]
    D --> E["รายงานภัยพิบัติ / รายงานสถานการณ์<br/>อ่านค่าสรุป"]
```

- `dataDisaster(['orgId'=>…, 'year'=>…])` อ่านแบบสอบถาม `HEALTHISSUE-DISASTER` ของกองทุน/ปีนั้น แล้วถอด JSON ในคอลัมน์ `data`
- `updateDisasterSummary()` วนทุกตัวชี้วัดใน `%tag%` กลุ่ม `project:problem:24` (ผ่าน `getIssue(cfg('project')->fund->disasterIssueId)`) สร้างคีย์ `พื้นที่|ระยะ|ระบบ` จาก `data.area/time/system` (หรือส่วนก่อน `-` ของชื่อตัวชี้วัด) แล้วดึง `scores.{คีย์}.score` มาเขียนลง `%project_issuesum%` แบบ upsert — แก้คะแนนในแบบสอบถามแล้วสรุปถูกปรับตามทันที ไม่เกิดแถวซ้ำ
- กระบวนการนี้ทำงานอัตโนมัติทุกครั้งที่มีการบันทึกช่องในแบบสอบถาม (`saveDisasterValue()` ใน [api.qt.issue.info.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/api/api.qt.issue.info.php)) จึงไม่ต้องมีขั้นตอนประมวลผลแยก

### 3.3 การวิเคราะห์ในบริบทแผนงาน

หน้าแผนงานกองทุน ([page.project.fund.planning.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/fund/page.project.fund.planning.php)) เป็นจุดเชื่อมระหว่างผลประเมินกับการวางแผน:

- แสดงแผนงานภัยพิบัติแยกตามปีงบประมาณ (ย้อนหลังได้ถึง 3 ปีจากปีปัจจุบัน) พร้อมสถานะอนุมัติ (MASTER/USE/LEARN) และจำนวนโครงการย่อย
- แต่ละปีมีแผนการเงิน (`%project_fundmoneyplan%`) และปุ่มสร้างแผนสุขภาพ/พิมพ์แผนสุขภาพ — ผลประเมินความพร้อมจึงถูกใช้เป็นฐานตั้งขนาดปัญหาและเป้าหมายในแผนสุขภาพปีนั้น ๆ
- การวิเคราะห์เชิงเปรียบเทียบที่ทำได้ทันที: คะแนนรายตัวชี้วัดเทียบกับเป้าหมายที่ตั้งในแผน (เพิ่ม/ลด) และเทียบข้ามปีจากข้อมูลใน `%project_issuesum%`

### 3.4 ข้อจำกัดและข้อเสนอแนะเชิงวิเคราะห์

| ประเด็น | รายละเอียด |
|---|---|
| คะแนนเป็นอัตนัย | คะแนน 0–10 เป็นการประเมินตนเองของหน่วยงาน ควรมีเกณฑ์rubricกำกับ (เช่น 0–3 = ยังไม่มี, 4–6 = มีบางส่วน, 7–10 = พร้อม) เพื่อให้เทียบข้ามกองทุนได้ |
| ไม่มีคะแนนรวม | ปัจจุบันรายงานแยกตามตัวชี้วัด ยังไม่มีดัชนีรวมระดับกองทุน/พื้นที่/ระยะ — หากต้องการคะแนนรวม ควรนิยามสูตรชัดเจน (เช่น ค่าเฉลี่ย 27 ตัวชี้วัด หรือเฉลี่ยรายมิติ) และเก็บเป็นค่าสรุปเพิ่ม |
| ค่าว่าง vs คะแนน 0 | ช่องที่ไม่ได้กรอกจะได้ `null` ใน `%project_issuesum%` ซึ่งรายงานแสดงเป็น `-`/เว้นว่าง ต่างจากคะแนน 0 ที่แปลว่า "ประเมินแล้วว่าไม่มีความพร้อม" — ต้องระวังในการตีความ |
| ความสอดคล้องชื่อตัวชี้วัด | คีย์ `scores` ใน schema ต้องตรงกับชื่อใน `%tag%` เป๊ะ ๆ (รวมช่องว่าง) หากแก้ชื่อฝั่งใดฝั่งหนึ่ง ค่านั้นจะหายเงียบ ๆ (`?? null`) ควรมีขั้นตอนตรวจสอบความครบถ้วน 27 ตัวชี้วัดก่อนล็อกแบบสอบถาม |

---

## 4. แนวทางการรายงานผลการวิเคราะห์

อ้างอิง: [page.project.planning.situation.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/page.project.planning.situation.php) (รายงานสถานการณ์ทั่วไป) และ [page.project.planning.disaster.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/page.project.planning.disaster.php) (รายงานภัยพิบัติโดยเฉพาะ)

### 4.1 หลักการรายงาน

รายงานทั้งสองหน้าใช้สถาปัตยกรรมเดียวกัน: หน้าเว็บ (Page) สร้างตัวกรองและพื้นที่แสดงผล → เรียก API สรุปข้อมูล → วาดกราฟและตารางด้วย Google Charts ผ่าน callback ฝั่งไคลเอนต์ ([project.planning.situation.js](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/js/project.planning.situation.js)) ต่างกันที่แหล่งข้อมูลและรูปแบบการนำเสนอ:

| ประเด็น | รายงานสถานการณ์ทั่วไป | รายงานภัยพิบัติ |
|---|---|---|
| URL | `project/planning/situation` | `project/planning/disaster` |
| API | `api/project/planning/situations/summary` | `api/project/planning/disaster/summary` |
| แหล่งข้อมูล | ขนาดปัญหา/เป้าหมายจากแผนงาน (`%project_tr%`) + ค่าเฉลี่ยจากแบบสอบถาม (`%project_issuesum%`) | คะแนนความพร้อมจาก `%project_issuesum%` อย่างเดียว (`planId = 24`) |
| ตัวกรอง | แผนงาน, สถานการณ์, เขต, จังหวัด, อำเภอ, กองทุน | กองทุน (ค้นหาได้), สถานการณ์แบบจัดกลุ่ม 3 มิติ |
| การนำเสนอ | กราฟเส้นรวม 1 กราฟ + ตารางสรุป | กราฟแท่งแยกตามตัวชี้วัด + ตารางใต้กราฟทุกตัวชี้วัด |

### 4.2 รายงานประเมินความพร้อมภัยพิบัติ (หน้า disaster)

- **ตัวกรองกองทุน:** ดึงเฉพาะกองทุนที่มีข้อมูลภัยพิบัติใน `%project_issuesum%` (`getFunds()`) เลือกได้หลายกองทุน และมีช่องค้นหาชื่อกองทุน
- **ตัวกรองสถานการณ์แบบจัดกลุ่ม:** ตัวชี้วัดจาก `%tag%` กลุ่ม `project:problem:24` ถูกแยกมิติด้วย `|` และ `-` แล้วจัดกลุ่มแสดงผลตามลำดับ ต้นน้ำ→กลางน้ำ→ปลายน้ำ, ก่อน→ขณะ→หลังเกิดภัย, Hardware→Software→Peopleware (`getGroupedProblems()` / `renderGroupedProblemFilter()`) เลือกได้หลายตัวชี้วัดพร้อมกัน
- **API สรุปผล** ([api.project.planning.disaster.summary.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/api/api.project.planning.disaster.summary.php)): สำหรับแต่ละตัวชี้วัดที่เลือก สร้างแถวข้อมูลทุกปี × ทุกกองทุนที่เลือก (CROSS JOIN ปีที่มีข้อมูลกับรายชื่อกองทุน) เพื่อให้กราฟต่อเนื่องแม้กองทุนใดไม่มีข้อมูลในปีใดปีหนึ่ง คืนค่าในรูปแบบ `{problemId, problemName, data: {ปี: [{orgName, value}]}}`
- **การแสดงผล:** `reportDisasterCallback()` สร้างบล็อกแยกต่อตัวชี้วัด ประกอบด้วยกราฟแท่ง (แกน X = ปี พ.ศ., แกน Y = คะแนน 0–10, แต่ละเส้น/แท่ง = กองทุน) และตารางสรุป (แถว = กองทุน, คอลัมน์ = ปี) อยู่ใต้กราฟเดียวกัน — อ่านเปรียบเทียบข้ามกองทุนและข้ามปีได้ในบล็อกเดียว

### 4.3 รายงานสถานการณ์ทั่วไป (หน้า situation) ในฐานะต้นแบบ

หน้า [page.project.planning.situation.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/page.project.planning.situation.php) เป็นต้นแบบที่รายงานภัยพิบัติพัฒนาต่อยอด:

- ตัวกรองครบมิติเชิงพื้นที่ (เขต/จังหวัด/อำเภอ/กองทุน) และเลือกแหล่งข้อมูลได้: "สถานการณ์จากแผนงาน" (`graph_total`) หรือ "สถานการณ์จากแบบสอบถาม" (`graph_qt`)
- API คำนวณค่าเฉลี่ยขนาดปัญหา/เป้าหมาย (`AVG(num1/num2)`) และค่าเฉลี่ยจากแบบสอบถาม (`AVG(issueValue)`) แยกตามมิติที่เลือก — รูปแบบนี้ใช้ซ้ำกับภัยพิบัติได้หากต้องการรายงานเชิงพื้นที่ (เขต/จังหวัด) ในอนาคต
- ทั้งสองหน้ารองรับการฝังในหน้าอื่นผ่านพารามิเตอร์ (`plan`, `problem`, `org`, `coProject`, `hide`) และโหมด debug สำหรับตรวจสอบคำสั่ง SQL

### 4.4 รูปแบบผลลัพธ์ที่ผู้ใช้ได้รับ

```mermaid
flowchart TD
    A["ผู้ใช้เลือกกองทุน + ตัวชี้วัด"] --> B["GET api/project/planning/disaster/summary"]
    B --> C["JSON: summary[problemId]<br/>{problemName, data[ปี][กองทุน]=คะแนน}"]
    C --> D["กราฟแท่งรายตัวชี้วัด<br/>เปรียบเทียบกองทุน × ปี"]
    C --> E["ตารางสรุปใต้กราฟ<br/>คะแนนรายกองทุน/ปี (ว่าง = -)"]
```

- **เชิงเปรียบเทียบ:** เห็นความพร้อมของแต่ละกองทุนในตัวชี้วัดเดียวกัน และพัฒนาการข้ามปีงบประมาณ
- **เชิงวินิจฉัย:** กรองเฉพาะมิติที่สนใจ (เช่น ปลายน้ำ + ขณะเกิดภัย + Peopleware) เพื่อหาจุดอ่อนร่วมของหลายกองทุน
- **เชิงติดตาม:** ใช้ข้อมูลชุดเดียวกันกับที่บันทึกในแผนงาน ทำให้ตัวเลขในรายงานตรงกับตัวเลขในแผนสุขภาพของกองทุน

---

## 5. สรุปการออกแบบและข้อเสนอแนะ

1. **จุดแข็ง:** แยกข้อมูลดิบ (JSON ในแบบสอบถาม) ออกจากข้อมูลสรุป (`%project_issuesum%`) อย่างชัดเจน สรุปสร้างใหม่ได้เสมอ เพิ่มตัวชี้วัดได้โดยแก้ `%tag%` + schema โดยไม่ต้องแก้โค้ดรายงาน และทุกชั้นใช้คีย์มิติเดียวกัน (`พื้นที่|ระยะ|ระบบ`)
2. **ควรปรับปรุง:**
   - ลบแถวสรุปใน `%project_issuesum%` เมื่อลบแบบสอบถาม เพื่อไม่ให้รายงานแสดงข้อมูลของแบบที่ถูกลบ
   - เพิ่มการตรวจสอบความครบถ้วนก่อนล็อกแบบสอบถาม (ครบ 27 ตัวชี้วัด) และนิยามเกณฑ์แปลผลคะแนน 0–10 ให้เป็นมาตรฐานเดียวกันทุกกองทุน
   - พิจารณาคะแนนรวมรายกองทุน/รายมิติ (เช่น ค่าเฉลี่ยรายพื้นที่หรือรายระยะ) เป็นค่าสรุปเพิ่มเติมใน `%project_issuesum%` หรือคำนวณใน API รายงาน เพื่อให้ผู้บริหารเห็นภาพรวมได้เร็วขึ้น
   - แก้ชื่อฟิลด์ที่พิมพ์ผิดใน schema (`HarPeoplewaredware.note` ของกลางน้ำ|ขณะเกิดภัย|Peopleware) ให้ตรงรูปแบบมาตรฐาน
3. **การทดสอบ:** ระบบทดสอบอยู่ที่ `http://localhost/hsmi/localfund.com/` — ต้อง login ก่อน จึงยังไม่ได้ยืนยันผลผ่านเบราว์เซอร์ในรอบนี้ แนะนำทดสอบหลัง login: สร้างแบบภัยพิบัติ → ป้อนคะแนน → ตรวจค่าในแผนงาน → ตรวจกราฟ/ตารางในหน้ารายงานภัยพิบัติ

---

## ภาคผนวก: ไฟล์ที่เกี่ยวข้อง

| ไฟล์ | บทบาท |
|---|---|
| [page.qt.issue.home.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/page.qt.issue.home.php) | หน้ารายการแบบสอบถามสถานการณ์สุขภาพ (รวมภัยพิบัติ) |
| [page.qt.disaster.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/page.qt.disaster.php) | หน้าแบบประเมินความพร้อมภัยพิบัติ (ป้อน/แก้ไขคะแนน) |
| [schema.qt.disaster.json](/Users/httpdocs/cms/seti4.00/modules/qt/assets/schema.qt.disaster.json) | นิยามตัวชี้วัด 27 ข้อ + ข้อมูลหน่วยงาน |
| [page.qt.issue.form.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/page.qt.issue.form.php) | ฟอร์มสร้างแบบสอบถาม (รวมเงื่อนไขเก็บฉบับเดียว/ปี) |
| [api.qt.disaster.create.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/api/api.qt.disaster.create.php) | API สร้างแบบสอบถามภัยพิบัติ |
| [api.qt.issue.info.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/api/api.qt.issue.info.php) | API บันทึกค่าและสั่งคำนวณสรุปภัยพิบัติ |
| [model.project.health.issue.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/model/model.project.health.issue.php) | โมเดลหลัก: `dataDisaster()`, `updateDisasterSummary()`, `getIssue()` |
| [page.project.fund.planning.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/fund/page.project.fund.planning.php) | หน้าแผนงานกองทุน (จุดเชื่อมผลประเมินสู่แผนสุขภาพ) |
| [project.planning.js](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/js/project.planning.js) | ดึงคะแนนภัยพิบัติไปบันทึกในแผนงาน |
| [page.project.planning.situation.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/page.project.planning.situation.php) | รายงานสถานการณ์ทั่วไป (ต้นแบบรายงาน) |
| [page.project.planning.disaster.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/page.project.planning.disaster.php) | รายงานประเมินความพร้อมภัยพิบัติ |
| [api.project.planning.disaster.summary.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/api/api.project.planning.disaster.summary.php) | API สรุปข้อมูลรายงานภัยพิบัติ |
| [project.planning.situation.js](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/js/project.planning.situation.js) | วาดกราฟ/ตารางรายงาน (ทั่วไป + ภัยพิบัติ) |
