# รายงานการออกแบบและขั้นตอนการทำงาน: รายงานประเมินความพร้อมในการจัดการภัยพิบัติ

- ไฟล์หลัก: `modules/project/template/localfund/planning/page.project.planning.disaster.php`
- แผนงาน: `planId = 24` (แผนงานภัยพิบัติ)
- ขอบเขต: หน้ารายงาน, ประเด็นสถานการณ์, การดึงข้อมูล และรูปแบบการแสดงผล
- วิธีจัดทำ: อ่านจากซอร์สโค้ดเท่านั้น ยังไม่ได้รันหน้าเว็บหรือทดสอบ SQL

---

## 1. การออกแบบระบบ

### 1.1 ภาพรวม

![ภาพรวมสถาปัตยกรรม](./diagrams/01-architecture.png)

### 1.2 หลักการออกแบบ

- **แยกข้อมูลดิบกับข้อมูลสรุป** ข้อมูลดิบอยู่ใน JSON ของแบบสอบถาม (`qtmast.data`) ส่วนข้อมูลสรุปอยู่ใน `project_issuesum` ซึ่งสร้างใหม่ได้เสมอ
- **ใช้มิติเดียวกันทุกชั้น** คีย์ `พื้นที่|ระยะ|ระบบ` ถูกใช้ตั้งแต่ schema ถึงรายงาน
- **ใช้ Report widget ร่วมกัน** หน้าเว็บสร้างตัวกรองและพื้นที่ผลลัพธ์ จากนั้น widget เรียก API ผ่าน `data-query` และส่งผลให้ callback `reportDisasterCallback` ที่ระบุใน `data-callback`
- **โครงหน้า** `Scaffold` ประกอบด้วย `AppBar` (ชื่อ "ประเมินความพร้อมในการจัดการภัยพิบัติ"), `body` (Report) และ `script` (โหลด Google Charts และ JS ของรายงาน)

---

## 2. หน้าแสดงรายการสรุปสถานการณ์จำแนกตามแผนงาน

### 2.1 โครงสร้างตัวกรอง (แถบซ้าย)

| ตัวกรอง                     | ชนิด              | แหล่งข้อมูล                                           | เงื่อนไข                                       |
| --------------------------- | ----------------- | ----------------------------------------------------- | ---------------------------------------------- |
| แผนงาน (`for_plan`)         | hidden            | `planId = 24`                                         | ตัวเลือกแผนงานถูกซ่อน เพราะ `planId` มีค่าเสมอ |
| กองทุน (`for_fund[]`)       | checkbox          | `getFunds()` จาก `project_issuesum` ที่ `planId = 24` | แสดงเฉพาะกองทุนที่มีข้อมูลภัยพิบัติ ค้นหาได้   |
| สถานการณ์ (`for_problem[]`) | checkbox แบบกลุ่ม | `getGroupedProblems()` จาก `%tag%`                    | แสดงเมื่อไม่ได้ระบุ `problem` มาจาก URL        |
| ประเภท (`for_cotype`)       | checkbox          | `%project_orgco%`                                     | แสดงเฉพาะเมื่อมี `coProject`                   |

ตัวกรองของ ampur, changwat และ area ถูก comment ไว้ในโค้ด จึงไม่มีผลในหน้านี้

### 2.2 การแสดงรายการจำแนกตามแผนงาน

- หน้านี้ผูกกับแผนงานภัยพิบัติโดยตรง ทุกการดึงข้อมูลกรองด้วย `planId`
- ตัวเลือกสถานการณ์ดึงจาก `%tag%` กลุ่ม `project:problem:{planId}` เฉพาะรายการที่ `process > 0`

---

## 3. ประเด็นแผนการจัดการภัยพิบัติ

สถานการณ์แต่ละรายการถูกเก็บใน `%tag%` โดยชื่อใช้รูปแบบ `กลุ่มหลัก|กลุ่มย่อย|ระบบ-ชื่อสถานการณ์`

![การจำแนกสถานการณ์](./diagrams/03-problem-classification.png)

| มิติ          | ค่าที่เป็นไปได้                      | ลำดับการแสดง             |
| ------------- | ------------------------------------ | ------------------------ |
| กลุ่มหลัก     | ต้นน้ำ, กลางน้ำ, ปลายน้ำ             | 1                        |
| กลุ่มย่อย     | ก่อนเกิดภัย, ขณะเกิดภัย, หลังเกิดภัย | 2                        |
| ระบบ          | Hardware, Software, Peopleware       | 3                        |
| ชื่อสถานการณ์ | ข้อความหลัง `-` ของส่วนที่ 3         | ตาม `weight` และ `catid` |

- ชื่อที่ไม่มีโครงสร้าง 3 ส่วน จะใช้ชื่อเต็มเป็นทั้งระบบและป้ายกำกับ โดยกลุ่มหลักและกลุ่มย่อยเป็นค่าว่าง
- การเรียงลำดับใช้ `uksort` โดยเทียบตามกลุ่มหลัก, กลุ่มย่อย และระบบตามลำดับนี้

---

## 4. การดึงข้อมูลมาแสดง

### 4.1 ขั้นตอนต้นทางของข้อมูล

1. ผู้ใช้กรอกแบบประเมิน `HEALTHISSUE-DISASTER` ที่ `qt/{qtRef}/disaster` (ใช้ schema `schema.qt.disaster.json`)
2. ระบบสร้าง master ผ่าน `api/qt/disaster/create`
3. เมื่อบันทึกช่องคะแนน `api/qt/issue/info/{qtRef}/save.disaster.value` เรียก `ProjectHealthIssueModel::dataDisaster()` และ `updateDisasterSummary()`
4. `updateDisasterSummary()` สร้างคีย์ `พื้นที่|ระยะ|ระบบ` แล้วเขียนค่าลง `project_issuesum` ด้วย `INSERT ... ON DUPLICATE KEY UPDATE`

### 4.2 ขั้นตอนในฝั่งรายงาน

![ลำดับการทำงานของรายงาน](./diagrams/02-sequence-workflow.png)

1. หน้า Page สร้าง HTML ของตัวกรองและพื้นที่ผลลัพธ์
2. เมื่อผู้ใช้เปลี่ยนตัวกรอง JS ที่ `#project-planning-disaster` เรียก `$drawReport.doAction()`
3. widget ส่ง GET ไปที่ `api/project/planning/disaster/summary` พร้อม `for_plan`, `for_problem[]`, `for_fund[]`
4. API ตรวจว่ามี `plan` และ `problem` หรือไม่ ถ้าไม่มีจะคืนค่า meta ที่ `summary` ว่าง

![ขั้นตอนการดึงข้อมูลใน API](./diagrams/04-api-query-flow.png)

5. API วนทีละ `problemId` และ query ชื่อสถานการณ์จาก `%tag%` และ query ข้อมูลรายปีจาก `project_issuesum`
6. ตารางถูก `CROSS JOIN` กับ `%db_org%` แล้ว `LEFT JOIN` กลับมาที่ `project_issuesum` เพื่อให้ทุกปีมีทุกกองทุนครบ ค่าที่ไม่มีจะเป็น `NULL`
7. ผลลัพธ์ถูกจัดกลุ่มเป็น `summary[problemId].data[budgetYear][] = {budgetYear, orgName, value}`

### 4.3 ตัวอย่างรูปแบบ JSON (ตัวอย่างประกอบ ค่าจริงขึ้นกับข้อมูล)

```json
{
	"status": true,
	"count": 0,
	"summary": {
		"101": {
			"problemId": "101",
			"problemName": "ตัวอย่างชื่อสถานการณ์",
			"data": {
				"2567": [
					{ "budgetYear": "2567", "orgName": "กองทุนตัวอย่าง A", "value": "7" },
					{ "budgetYear": "2567", "orgName": "กองทุนตัวอย่าง B", "value": null }
				]
			}
		}
	}
}
```

---

## 5. รูปแบบการแสดงผล

ฟังก์ชัน `reportDisasterCallback()` ใน `project.planning.situation.js` แสดงผลดังนี้ (ลำดับการทำงานดูในข้อ 4.2)

- **บล็อกต่อสถานการณ์** แต่ละ `problemId` มี `div.disaster-block` ที่ประกอบด้วย
  - กราฟ Column ความสูง 400px ใช้ `problemName` เป็นชื่อกราฟ
  - แกน X เป็นปี พ.ศ. (`budgetYear + 543`) และซีรีส์แต่ละเส้นเป็นกองทุน
  - แกน Y เริ่มที่ 0 ใช้ค่า `value` (คะแนน 0–10)
- **ตารางสรุป** ใต้กราฟในบล็อกเดียวกัน (`widget-table -center`) แถวเป็นกองทุน คอลัมน์เป็นปี และค่าว่างแสดงเป็น `-`
- **กรณีไม่มีข้อมูล** แสดง notify "ไม่มีข้อมูลตามเงื่อนไขที่ร้องขอ"
- **โหมด debug** เมื่อ `debug = report` จะแสดงรายละเอียดคำขอและ SQL ในส่วน `report-output-debug`
- **การจัดวาง** ใช้ CSS ที่ตั้งใน `script()` ให้แถบตัวกรองกว้าง 30rem และขยายเมื่อ hover

---

## 6. ไฟล์ที่เกี่ยวข้องและหน้าที่

| ไฟล์                                                                                                                                                                | หน้าที่                                                                      |
| ------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| [page.project.planning.disaster.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/page.project.planning.disaster.php)                   | หน้าหลัก ประกอบ Scaffold, ตัวกรอง, Report widget และ CSS/JS                  |
| [api.project.planning.disaster.summary.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/api/api.project.planning.disaster.summary.php) | API สรุปข้อมูลรายสถานการณ์, รายปี และรายกองทุน                               |
| [project.planning.situation.js](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/js/project.planning.situation.js)                          | `reportDisasterCallback()` วาดกราฟและตาราง, ตัวกรองกองทุนค้นหาได้            |
| [model.project.health.issue.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/model/model.project.health.issue.php)                              | `dataDisaster()`, `updateDisasterSummary()` เขียนข้อมูลลง `project_issuesum` |
| [api.qt.issue.info.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/api/api.qt.issue.info.php)                                                       | เรียกการคำนวณสรุปเมื่อบันทึกคะแนน                                            |
| [page.qt.disaster.php](/Users/httpdocs/cms/seti4.00/modules/qt/template/localfund/page.qt.disaster.php)                                                             | หน้ากรอกคะแนนแบบประเมิน                                                      |
| [schema.qt.disaster.json](/Users/httpdocs/cms/seti4.00/modules/qt/assets/schema.qt.disaster.json)                                                                   | นิยามตัวชี้วัด 27 ข้อ                                                        |
| [page.project.planning.situation.php](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/page.project.planning.situation.php)                 | รายงานสถานการณ์ทั่วไป ใช้เป็นต้นแบบ                                          |
| [CONTEXT.planning.disaster.md](/Users/httpdocs/cms/seti4.00/modules/project/template/localfund/planning/.agents/CONTEXT.planning.disaster.md)                       | บันทึกข้อกำหนดและ ADR ของตัวกรอง                                             |
| [.analysys.disaster.md](/Users/httpdocs/cms/seti4.00/core/.analysys.disaster.md)                                                                                    | รายงานการพัฒนาระบบฉบับก่อนหน้า                                               |

---

## 7. URL ที่เกี่ยวข้อง

| URL                                   | หน้าที่                                                                                                       |
| ------------------------------------- | ------------------------------------------------------------------------------------------------------------- |
| `project/planning/disaster`           | หน้ารายงานประเมินความพร้อมภัยพิบัติ (รับ `problem`, `area`, `changwat`, `ampur`, `org`, `coProject`, `debug`) |
| `project/planning/situation`          | รายงานสถานการณ์ทั่วไป (ต้นแบบ)                                                                                |
| `qt/{qtRef}/disaster`                 | หน้ากรอกคะแนนแบบประเมินภัยพิบัติ                                                                              |
| `qt/{qtRef}/disaster` (จากหน้ารายการ) | ลิงก์จาก `page.qt.issue.home.php` และ `page.project.fund.info.eval.health.php`                                |
| `project/planning/...` เมนูนำทาง      | ไม่พบลิงก์ไปยังหน้าภัยพิบัติในเมนู `widget.project.planning.nav.php` จึงต้องเปิดด้วย URL โดยตรง               |

---

## 8. API ที่เกี่ยวข้อง

| Endpoint                                        | ไฟล์ / คลาส                                      | หน้าที่                                                         |
| ----------------------------------------------- | ------------------------------------------------ | --------------------------------------------------------------- |
| `GET api/project/planning/disaster/summary`     | `ProjectPlanningDisasterSummaryApi`              | คืนค่าสรุปรายสถานการณ์ รายปี และรายกองทุน                       |
| `api/qt/disaster/create`                        | `QtDisasterCreateApi`                            | สร้างแบบประเมินภัยพิบัติ (`qtForm = HEALTHISSUE-DISASTER`)      |
| `api/qt/issue/info/{qtRef}/save.disaster.value` | `saveDisasterValue()` ใน `api.qt.issue.info.php` | บันทึกคะแนนและคำนวณสรุปลง `project_issuesum`                    |
| `api/project/planning/qt/issue/{orgId}?year=`   | `api.project.planning.qt.issue.php`              | อ่านคะแนนแบบประเมินสำหรับหน้าแผนงานของกองทุน (ไม่ใช่หน้ารายงาน) |

---

## 9. ข้อสังเกตจากการอ่านโค้ด

ข้อต่อไปนี้ยังไม่ได้ทดสอบ ควรตรวจสอบก่อนแก้ไข

1. **การตัดทศนิยมของคะแนน** API ใช้ `CAST(tr.issueValue AS INTEGER)` ซึ่งอาจตัดทศนิยมออก ควรตรวจชนิดของ `issueValue` ใน `project_issuesum`
2. **การ hardcode แผนงาน** ชื่อสถานการณ์ใน API ใช้ `tagGroup = "project:problem:24"` แต่ตัวกรองใช้ `planId` ถ้าแผนงานเปลี่ยนจะไม่สอดคล้องกัน
3. **ค่าตั้งที่ไม่พบ** `updateDisasterSummary()` ใช้ `cfg('project')->fund->disasterIssueId` แต่ไม่พบการกำหนดค่านี้ในไฟล์ของ repo
4. **ช่องโหว่ XSS** `script()` แทรก `post('coProject')` ลงใน inline script โดยไม่ escape ควรใช้ค่า `$this->coProject` ที่ผ่าน `SG\getFirstInt()` แล้วแทน
5. **CORS เปิดกว้าง** API ตั้ง `Access-Control-Allow-Origin: *` ทำให้ข้อมูลรายกองทุนอ่านได้จากทุก origin ควรยืนยันว่าตั้งใจ
6. **โค้ดที่ไม่ได้ใช้งาน** ได้แก่ `getProblems()`, คำสั่ง `return` ที่ไม่ถึงใน `renderGroupedProblemFilter()`, ค่า `Line` ที่ไม่ถูกเรียกใน JS (`chartType` คงที่เป็น `Column`) และ `graphType = 'Line'` ที่ไม่มีผล
7. **เอกสารไม่ตรงกับโค้ด** docblock ของ `renderGroupedProblemFilter()` ระบุว่าคืน string แต่ฟังก์ชันคืน array
8. **ค่า meta** `count` ไม่ได้ถูกอัปเดต และ `resolveGroupBy()` ไม่ได้ถูกใช้ใน `aggregateQuery()`
9. **การลบข้อมูล** ไม่พบการลบแถวใน `project_issuesum` ในเส้นทางลบแบบประเมิน (`ProjectHealthIssueModel::delete()`) ทำให้สรุปอาจค้างหลังลบแบบ
