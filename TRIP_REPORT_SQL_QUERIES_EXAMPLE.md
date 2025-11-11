# أمثلة على SQL Queries الفعلية - Trip Summary Report

## 📋 مثال عملي: جهاز واحد (Device ID = 123)

---

## 1️⃣ جلب معلومات الجهاز

```sql
-- Query 1: جلب معلومات الجهاز الأساسية
SELECT 
    d.id,
    d.name,
    d.imei,
    d.vehicle_brand,
    d.vehicle_model,
    d.company_id,
    d.branch_id,
    d.traccar_device_id,
    d.current_driver_id,
    d.min_moving_speed,
    d.icon_colors
FROM devices d
WHERE d.id = 123;

-- النتيجة:
-- id: 123
-- name: 'Vehicle 001'
-- imei: '867747079240006'
-- vehicle_brand: 'Toyota'
-- vehicle_model: 'Camry'
-- company_id: 5
-- branch_id: 10
-- traccar_device_id: 763
-- current_driver_id: 45
-- min_moving_speed: 6
-- icon_colors: '{"moving":"green","stopped":"yellow","offline":"red","engine":"yellow"}'
```

---

## 2️⃣ جلب معلومات Traccar Device

```sql
-- Query 2: جلب معلومات Traccar Device
SELECT 
    td.id,
    td.name,
    td.uniqueId,
    td.database_id,
    td.latestPosition_id,
    td.lastValidLatitude,
    td.lastValidLongitude,
    td.speed,
    td.time,
    td.moved_at,
    td.stoped_at,
    td.engine_on_at,
    td.engine_off_at
FROM traccar_devices td
WHERE td.id = 763;

-- النتيجة:
-- id: 763
-- name: 'Vehicle 001'
-- uniqueId: '867747079240006'
-- database_id: 2  ← مهم: يحدد قاعدة البيانات التي تحتوي على positions
-- latestPosition_id: 123456
-- lastValidLatitude: 21.40
-- lastValidLongitude: 39.513
-- speed: 45.5
-- time: '2024-01-15 10:30:00'
```

---

## 3️⃣ جلب المواضع (Positions)

```sql
-- Query 3: جلب المواضع من قاعدة بيانات أخرى
-- ملاحظة: يتم الاتصال بقاعدة بيانات أخرى (database_id = 2)
-- اسم الجدول: positions_763 (positions_ + traccar_device_id)

USE database_2;  -- قاعدة بيانات أخرى

SELECT 
    id,
    latitude,
    longitude,
    altitude,
    course,
    speed,
    time,
    device_time,
    server_time,
    valid,
    distance,
    sensors_values,
    other
FROM positions_763
WHERE time BETWEEN '2024-01-15 00:00:00' AND '2024-01-15 23:59:59'
ORDER BY time ASC
LIMIT 1000;  -- مثال: أول 1000 موضع

-- النتيجة (أول 3 مواضع):
-- id: 1001, latitude: 21.40, longitude: 39.513, time: '2024-01-15 08:00:00', speed: 0.0, distance: 0.0
-- id: 1002, latitude: 21.401, longitude: 39.514, time: '2024-01-15 08:00:30', speed: 15.5, distance: 0.15
-- id: 1003, latitude: 21.402, longitude: 39.515, time: '2024-01-15 08:01:00', speed: 20.0, distance: 0.20
-- ... (آلاف المواضع)
```

---

## 4️⃣ جلب معلومات الشركة

```sql
-- Query 4: جلب معلومات الشركة
SELECT 
    c.id,
    c.name,
    c.address,
    c.comment
FROM companies c
WHERE c.id = 5;

-- النتيجة:
-- id: 5
-- name: 'شركة النقل السريع'
-- address: 'الرياض، المملكة العربية السعودية'
-- comment: ''
```

---

## 5️⃣ جلب معلومات الفرع

```sql
-- Query 5: جلب معلومات الفرع
SELECT 
    b.id,
    b.name,
    b.address,
    b.company_id,
    b.comment
FROM branches b
WHERE b.id = 10;

-- النتيجة:
-- id: 10
-- name: 'فرع الرياض'
-- address: 'الرياض، حي العليا'
-- company_id: 5
-- comment: ''
```

---

## 6️⃣ جلب Department (المجموعة)

```sql
-- Query 6: جلب معرف المجموعة من user_device_pivot
SELECT 
    udp.device_id,
    udp.user_id,
    udp.group_id
FROM user_device_pivot udp
WHERE udp.device_id = 123
  AND udp.user_id = 1;  -- معرف المستخدم الحالي

-- النتيجة:
-- device_id: 123
-- user_id: 1
-- group_id: 20

-- Query 7: جلب اسم المجموعة (Department)
SELECT 
    dg.id,
    dg.title,
    dg.user_id
FROM device_groups dg
WHERE dg.id = 20;

-- النتيجة:
-- id: 20
-- title: 'قسم النقل'
-- user_id: 1
```

---

## 7️⃣ جلب معلومات السائق

```sql
-- Query 8: جلب معلومات السائق الحالي
SELECT 
    ud.id,
    ud.name,
    ud.phone,
    ud.email,
    ud.device_id,
    ud.rfid
FROM user_drivers ud
WHERE ud.device_id = 123
   OR ud.id = 45  -- current_driver_id
LIMIT 1;

-- النتيجة:
-- id: 45
-- name: 'أحمد محمد'
-- phone: '0501234567'
-- email: 'ahmed@example.com'
-- device_id: 123
-- rfid: 'RFID123456'
```

---

## 8️⃣ جلب عدد الأحداث (Alerts)

```sql
-- Query 9: جلب عدد الأحداث في الفترة المحددة
SELECT 
    COUNT(*) as alerts_count
FROM events e
WHERE e.device_id = 123
  AND e.time BETWEEN '2024-01-15 00:00:00' AND '2024-01-15 23:59:59'
  AND e.type IN ('overspeed', 'geofence_in', 'geofence_out', 'alarm', 'maintenance', 'acceleration', 'braking', 'turning');

-- النتيجة:
-- alerts_count: 5
```

---

## 9️⃣ جلب الأحداث لرحلة معينة

```sql
-- Query 10: جلب عدد الأحداث لرحلة معينة (من وقت البداية إلى وقت النهاية)
SELECT 
    COUNT(*) as alerts_count
FROM events e
WHERE e.device_id = 123
  AND e.time BETWEEN '2024-01-15 08:00:00' AND '2024-01-15 09:30:00'  -- وقت الرحلة
  AND e.type IN ('overspeed', 'geofence_in', 'geofence_out', 'alarm', 'maintenance', 'acceleration', 'braking', 'turning');

-- النتيجة:
-- alerts_count: 0  -- لا توجد أحداث في هذه الرحلة
```

---

## 🔟 مثال على Query شامل (Eager Loading)

```sql
-- Query 11: جلب جميع البيانات دفعة واحدة (Eager Loading)
SELECT 
    d.id,
    d.name,
    d.imei,
    d.vehicle_brand,
    d.vehicle_model,
    d.company_id,
    d.branch_id,
    d.traccar_device_id,
    d.current_driver_id,
    c.id as company_id,
    c.name as company_name,
    b.id as branch_id,
    b.name as branch_name,
    ud.id as driver_id,
    ud.name as driver_name
FROM devices d
LEFT JOIN companies c ON d.company_id = c.id
LEFT JOIN branches b ON d.branch_id = b.id
LEFT JOIN user_drivers ud ON d.current_driver_id = ud.id
WHERE d.id = 123;

-- النتيجة:
-- id: 123
-- name: 'Vehicle 001'
-- imei: '867747079240006'
-- vehicle_brand: 'Toyota'
-- vehicle_model: 'Camry'
-- company_id: 5
-- company_name: 'شركة النقل السريع'
-- branch_id: 10
-- branch_name: 'فرع الرياض'
-- driver_id: 45
-- driver_name: 'أحمد محمد'
```

---

## 📊 ملخص Queries حسب الوظيفة

### عند تحميل التقرير الرئيسي:
1. ✅ Query 1: جلب معلومات الجهاز
2. ✅ Query 2: جلب معلومات Traccar Device
3. ✅ Query 3: جلب المواضع (Positions) - **الأهم والأكبر**
4. ✅ Query 4: جلب معلومات الشركة
5. ✅ Query 5: جلب معلومات الفرع
6. ✅ Query 6-7: جلب Department
7. ✅ Query 8: جلب معلومات السائق
8. ✅ Query 9: جلب عدد الأحداث

### عند الضغط على "+" (AJAX):
1. ✅ Query 3: جلب المواضع مرة أخرى (إذا لم تكن محملة)
2. ✅ Query 10: جلب عدد الأحداث لكل رحلة

---

## ⚠️ ملاحظات مهمة

1. **Query 3 (Positions)** هو الأكبر والأبطأ - قد يحتوي على آلاف أو ملايين السجلات
2. **Positions** موجودة في **قاعدة بيانات منفصلة** - يجب الاتصال بها أولاً
3. **DeviceHistory** يقوم بمعالجة المواضع في الذاكرة - قد يستغرق وقتاً طويلاً
4. **الأداء** محسّن باستخدام AJAX - المواضع تُحمّل فقط عند الطلب

---

## 🚀 تحسينات الأداء

### 1. استخدام Indexes:
```sql
-- على جدول positions_763
CREATE INDEX idx_time ON positions_763(time);
CREATE INDEX idx_device_time ON positions_763(device_time);
```

### 2. استخدام Chunking:
```php
// في DeviceHistory.php
$query->chunk(5000, function ($positions) {
    // معالجة كل 5000 موضع
});
```

### 3. استخدام Caching:
```php
// تخزين النتائج في Cache
Cache::remember("device_{$deviceId}_history_{$dateFrom}_{$dateTo}", 3600, function() {
    return $history->get();
});
```

