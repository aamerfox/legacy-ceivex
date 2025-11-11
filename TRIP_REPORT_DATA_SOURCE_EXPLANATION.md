# شرح تفصيلي لمصادر البيانات في تقرير Trip Summary Report

## 📋 نظرة عامة

هذا الملف يشرح بالتفصيل **من أين تأتي البيانات** في تقرير Trip Summary Report، مع مثال عملي على **جهاز واحد**.

---

## 🔍 الجداول المستخدمة

### 1. جدول `devices`
**الموقع:** قاعدة البيانات الرئيسية  
**الغرض:** معلومات الجهاز الأساسية

**البيانات المستخدمة:**
```sql
SELECT 
    id,                    -- معرف الجهاز
    name,                  -- اسم الجهاز
    imei,                  -- رقم IMEI
    vehicle_brand,         -- ماركة السيارة
    vehicle_model,         -- موديل السيارة
    company_id,           -- معرف الشركة
    branch_id,            -- معرف الفرع
    traccar_device_id,    -- معرف الجهاز في Traccar
    current_driver_id,     -- معرف السائق الحالي
    min_moving_speed,      -- الحد الأدنى لسرعة الحركة
    icon_colors            -- ألوان الحالة
FROM devices
WHERE id = ?
```

**مثال على البيانات:**
```php
[
    'id' => 123,
    'name' => 'Vehicle 001',
    'imei' => '867747079240006',
    'vehicle_brand' => 'Toyota',
    'vehicle_model' => 'Camry',
    'company_id' => 5,
    'branch_id' => 10,
    'traccar_device_id' => 763,
    'current_driver_id' => 45,
    'min_moving_speed' => 6,
    'icon_colors' => '{"moving":"green","stopped":"yellow","offline":"red","engine":"yellow"}'
]
```

---

### 2. جدول `traccar_devices`
**الموقع:** قاعدة البيانات الرئيسية  
**الغرض:** معلومات الجهاز في Traccar

**البيانات المستخدمة:**
```sql
SELECT 
    id,                    -- معرف Traccar
    name,                  -- اسم الجهاز
    uniqueId,              -- المعرف الفريد
    database_id,           -- معرف قاعدة البيانات التي تحتوي على positions
    latestPosition_id,      -- آخر موضع
    lastValidLatitude,     -- آخر خط عرض صحيح
    lastValidLongitude,    -- آخر خط طول صحيح
    speed,                 -- السرعة الحالية
    time,                  -- آخر وقت
    moved_at,              -- وقت آخر حركة
    stoped_at,             -- وقت آخر توقف
    engine_on_at,          -- وقت تشغيل المحرك
    engine_off_at          -- وقت إيقاف المحرك
FROM traccar_devices
WHERE id = ?
```

**مثال على البيانات:**
```php
[
    'id' => 763,
    'name' => 'Vehicle 001',
    'uniqueId' => '867747079240006',
    'database_id' => 2,  // قاعدة بيانات أخرى
    'latestPosition_id' => 123456,
    'lastValidLatitude' => 21.40,
    'lastValidLongitude' => 39.513,
    'speed' => 45.5,
    'time' => '2024-01-15 10:30:00',
    'moved_at' => '2024-01-15 10:00:00',
    'stoped_at' => '2024-01-15 09:45:00',
    'engine_on_at' => '2024-01-15 08:00:00',
    'engine_off_at' => '2024-01-15 18:00:00'
]
```

---

### 3. جدول `positions_{traccar_device_id}`
**الموقع:** قاعدة بيانات أخرى (يحددها `traccar_devices.database_id`)  
**الاسم:** `positions_763` (مثال: إذا كان `traccar_device_id = 763`)  
**الغرض:** جميع المواضع (GPS points) للجهاز

**البيانات المستخدمة:**
```sql
SELECT 
    id,                    -- معرف الموضع
    latitude,              -- خط العرض
    longitude,             -- خط الطول
    altitude,              -- الارتفاع
    course,                -- الاتجاه
    speed,                 -- السرعة
    time,                  -- وقت الموضع
    device_time,           -- وقت الجهاز
    server_time,           -- وقت الخادم
    valid,                 -- صحة الموضع
    distance,              -- المسافة من الموضع السابق
    sensors_values,        -- قيم المستشعرات
    other                  -- بيانات إضافية
FROM positions_763
WHERE time BETWEEN '2024-01-15 00:00:00' AND '2024-01-15 23:59:59'
ORDER BY time ASC
```

**مثال على البيانات (أول 3 مواضع):**
```php
[
    [
        'id' => 1001,
        'latitude' => 21.40,
        'longitude' => 39.513,
        'altitude' => 150.5,
        'course' => 45.0,
        'speed' => 0.0,
        'time' => '2024-01-15 08:00:00',
        'device_time' => '2024-01-15 08:00:00',
        'server_time' => '2024-01-15 08:00:01',
        'valid' => 1,
        'distance' => 0.0,
        'sensors_values' => '{"engine":1,"fuel":75}',
        'other' => '{"odometer":5000}'
    ],
    [
        'id' => 1002,
        'latitude' => 21.401,
        'longitude' => 39.514,
        'altitude' => 151.0,
        'course' => 45.5,
        'speed' => 15.5,
        'time' => '2024-01-15 08:00:30',
        'device_time' => '2024-01-15 08:00:30',
        'server_time' => '2024-01-15 08:00:31',
        'valid' => 1,
        'distance' => 0.15,  // 150 متر
        'sensors_values' => '{"engine":1,"fuel":75}',
        'other' => '{"odometer":5000.15}'
    ],
    [
        'id' => 1003,
        'latitude' => 21.402,
        'longitude' => 39.515,
        'altitude' => 152.0,
        'course' => 46.0,
        'speed' => 20.0,
        'time' => '2024-01-15 08:01:00',
        'device_time' => '2024-01-15 08:01:00',
        'server_time' => '2024-01-15 08:01:01',
        'valid' => 1,
        'distance' => 0.20,  // 200 متر
        'sensors_values' => '{"engine":1,"fuel":74.9}',
        'other' => '{"odometer":5000.35}'
    ]
]
```

---

### 4. جدول `companies`
**الموقع:** قاعدة البيانات الرئيسية  
**الغرض:** معلومات الشركة

**البيانات المستخدمة:**
```sql
SELECT 
    id,                    -- معرف الشركة
    name,                  -- اسم الشركة
    address,               -- العنوان
    comment                -- ملاحظات
FROM companies
WHERE id = ?
```

**مثال على البيانات:**
```php
[
    'id' => 5,
    'name' => 'شركة النقل السريع',
    'address' => 'الرياض، المملكة العربية السعودية',
    'comment' => ''
]
```

---

### 5. جدول `branches`
**الموقع:** قاعدة البيانات الرئيسية  
**الغرض:** معلومات الفرع

**البيانات المستخدمة:**
```sql
SELECT 
    id,                    -- معرف الفرع
    name,                  -- اسم الفرع
    address,               -- العنوان
    company_id,           -- معرف الشركة
    comment                -- ملاحظات
FROM branches
WHERE id = ?
```

**مثال على البيانات:**
```php
[
    'id' => 10,
    'name' => 'فرع الرياض',
    'address' => 'الرياض، حي العليا',
    'company_id' => 5,
    'comment' => ''
]
```

---

### 6. جدول `device_groups`
**الموقع:** قاعدة البيانات الرئيسية  
**الغرض:** مجموعات الأجهزة (Departments)

**البيانات المستخدمة:**
```sql
SELECT 
    id,                    -- معرف المجموعة
    title,                 -- اسم المجموعة (Department)
    user_id                -- معرف المستخدم
FROM device_groups
WHERE id = ?
```

**مثال على البيانات:**
```php
[
    'id' => 20,
    'title' => 'قسم النقل',
    'user_id' => 1
]
```

---

### 7. جدول `user_device_pivot`
**الموقع:** قاعدة البيانات الرئيسية  
**الغرض:** ربط الأجهزة بالمجموعات والمستخدمين

**البيانات المستخدمة:**
```sql
SELECT 
    device_id,             -- معرف الجهاز
    user_id,               -- معرف المستخدم
    group_id               -- معرف المجموعة
FROM user_device_pivot
WHERE device_id = ? AND user_id = ?
```

**مثال على البيانات:**
```php
[
    'device_id' => 123,
    'user_id' => 1,
    'group_id' => 20
]
```

---

### 8. جدول `user_drivers`
**الموقع:** قاعدة البيانات الرئيسية  
**الغرض:** معلومات السائقين

**البيانات المستخدمة:**
```sql
SELECT 
    id,                    -- معرف السائق
    name,                  -- اسم السائق
    phone,                 -- رقم الهاتف
    email,                 -- البريد الإلكتروني
    device_id,             -- معرف الجهاز
    rfid                   -- RFID
FROM user_drivers
WHERE device_id = ? OR id = ?
```

**مثال على البيانات:**
```php
[
    'id' => 45,
    'name' => 'أحمد محمد',
    'phone' => '0501234567',
    'email' => 'ahmed@example.com',
    'device_id' => 123,
    'rfid' => 'RFID123456'
]
```

---

### 9. جدول `events`
**الموقع:** قاعدة البيانات الرئيسية  
**الغرض:** الأحداث والتنبيهات

**البيانات المستخدمة:**
```sql
SELECT 
    COUNT(*) as count      -- عدد الأحداث
FROM events
WHERE device_id = ?
  AND time BETWEEN ? AND ?
  AND type IN ('overspeed', 'geofence_in', 'geofence_out', 'alarm', ...)
```

**مثال على البيانات:**
```php
[
    'count' => 5  // 5 أحداث في الفترة المحددة
]
```

---

## 🔄 تدفق البيانات - مثال عملي

### مثال: جهاز واحد (Device ID = 123)

#### **الخطوة 1: جلب معلومات الجهاز**
```php
// من جدول devices
$device = Device::with(['company', 'branch'])->find(123);

// النتيجة:
[
    'id' => 123,
    'name' => 'Vehicle 001',
    'imei' => '867747079240006',
    'vehicle_brand' => 'Toyota',
    'vehicle_model' => 'Camry',
    'company_id' => 5,
    'branch_id' => 10,
    'traccar_device_id' => 763,
    'current_driver_id' => 45,
    'company' => [
        'id' => 5,
        'name' => 'شركة النقل السريع'
    ],
    'branch' => [
        'id' => 10,
        'name' => 'فرع الرياض'
    ]
]
```

#### **الخطوة 2: جلب معلومات Traccar Device**
```php
// من جدول traccar_devices
$traccarDevice = TraccarDevice::find(763);

// النتيجة:
[
    'id' => 763,
    'database_id' => 2,  // قاعدة بيانات أخرى
    'lastValidLatitude' => 21.40,
    'lastValidLongitude' => 39.513
]
```

#### **الخطوة 3: جلب المواضع (Positions)**
```php
// من جدول positions_763 في قاعدة بيانات أخرى (database_id = 2)
$positions = $device->traccar->positions()
    ->whereBetween('time', ['2024-01-15 00:00:00', '2024-01-15 23:59:59'])
    ->orderBy('time', 'ASC')
    ->get();

// النتيجة: آلاف المواضع (مثال: 5000 موضع)
[
    ['id' => 1001, 'latitude' => 21.40, 'longitude' => 39.513, 'time' => '2024-01-15 08:00:00', 'speed' => 0, 'distance' => 0],
    ['id' => 1002, 'latitude' => 21.401, 'longitude' => 39.514, 'time' => '2024-01-15 08:00:30', 'speed' => 15.5, 'distance' => 0.15],
    ['id' => 1003, 'latitude' => 21.402, 'longitude' => 39.515, 'time' => '2024-01-15 08:01:00', 'speed' => 20.0, 'distance' => 0.20],
    // ... المزيد من المواضع
]
```

#### **الخطوة 4: معالجة المواضع وتجميعها (DeviceHistory)**
```php
// DeviceHistory يقوم بـ:
// 1. تجميع المواضع في مجموعات (Groups)
// 2. حساب الإحصائيات (Statistics)

$history = new DeviceHistory($device);
$history->setRange('2024-01-15 00:00:00', '2024-01-15 23:59:59');
$data = $history->get();

// النتيجة:
[
    'root' => Group {
        'key' => 'root',
        'stats' => [
            'distance' => 5672.13,        // إجمالي المسافة (كم)
            'drive_duration' => 355800,   // مدة الحركة (ثانية) = 98h 50s
            'stop_duration' => 1153178,   // مدة التوقف (ثانية) = 320h 19min 38s
            'engine_idle' => 252570,      // مدة الخمول (ثانية) = 70h 9min 30s
            'engine_work' => 355800,      // مدة عمل المحرك (ثانية) = 98h 50s
            'speed_avg' => 45.5,          // متوسط السرعة
            'speed_max' => 120.0,         // أقصى سرعة
            'overspeed_count' => 3         // عدد مرات تجاوز السرعة
        ],
        'startPosition' => Position { ... },
        'endPosition' => Position { ... }
    },
    'groups' => [
        Group { 'key' => 'drive', 'startPosition' => ..., 'endPosition' => ..., 'stats' => [...] },  // رحلة 1
        Group { 'key' => 'stop', 'startPosition' => ..., 'endPosition' => ..., 'stats' => [...] },   // توقف 1
        Group { 'key' => 'drive', 'startPosition' => ..., 'endPosition' => ..., 'stats' => [...] },  // رحلة 2
        // ... المزيد من المجموعات
    ]
]
```

#### **الخطوة 5: جلب معلومات إضافية**
```php
// 1. Department (من user_device_pivot -> device_groups)
$pivot = DB::table('user_device_pivot')
    ->where('device_id', 123)
    ->where('user_id', 1)
    ->first();
// Result: group_id = 20

$group = DeviceGroup::find(20);
// Result: 'title' => 'قسم النقل'

// 2. Driver (من user_drivers)
$driver = UserDriver::where('device_id', 123)->first();
// Result: ['id' => 45, 'name' => 'أحمد محمد']

// 3. Alerts (من events)
$alertsCount = Event::where('device_id', 123)
    ->whereBetween('time', ['2024-01-15 00:00:00', '2024-01-15 23:59:59'])
    ->count();
// Result: 5
```

#### **الخطوة 6: بناء صف الملخص (Summary Row)**
```php
// النتيجة النهائية:
[
    'company' => 'شركة النقل السريع',
    'branch' => 'فرع الرياض',
    'department' => 'قسم النقل',
    'object' => 'Vehicle 001',
    'vehicle_brand' => 'Toyota',
    'vehicle_model' => 'Camry',
    'driver' => 'أحمد محمد',
    'imei_no' => '867747079240006',
    'distance' => '5672.13 Km',
    'running' => '98h 50s',
    'idle' => '70h 9min 30s',
    'stop' => '320h 19min 38s',
    'inactive' => '0s',
    'work' => '98h 50s',
    'working_days' => '19',
    'running_vs_stop' => [
        'running_percent' => 23.1,
        'stop_percent' => 76.9
    ],
    'first_ignition_on_time' => '10:10:37',
    'first_ignition_on_location' => '21.40- 39.513',
    'last_ignition_off_time' => '18:30:00',
    'last_ignition_off_location' => '24.711 45.845',
    'speed_avg' => 45,
    'speed_max' => 120,
    'over_speed' => 3,
    'alerts' => 5,
    'no_of_trip' => 15,  // عدد الرحلات
    'device_id' => 123
]
```

#### **الخطوة 7: بناء تفاصيل الرحلات (Trips)**
```php
// لكل رحلة (drive group):
foreach ($groups as $group) {
    if ($group->getKey() === 'drive') {
        // رحلة 1:
        [
            'start_time' => '2024-01-15 08:00:00',
            'start_location' => 'الرياض، حي العليا',
            'start_odometer' => '5000',
            'start_coordinate' => '(21.40, 39.513)',
            'end_time' => '2024-01-15 09:30:00',
            'end_location' => 'الرياض، حي النرجس',
            'end_odometer' => '5120',
            'end_coordinate' => '(21.50, 39.600)',
            'driver' => 'أحمد محمد',
            'distance' => '120.5 Km',
            'total_distance' => '120.5 Km',
            'running' => '1h 30min',
            'idle' => '0s',
            'work' => '1h 30min',
            'inactive' => '0s',
            'stop' => '0s',
            'speed_avg' => 80,
            'speed_max' => 120,
            'over_speed' => 1,
            'alerts' => 0,
            'status_color' => '#00FF00'  // أخضر (Moving)
        ],
        
        // رحلة 2:
        [
            'start_time' => '2024-01-15 10:00:00',
            'start_location' => 'الرياض، حي النرجس',
            'start_odometer' => '5120',
            'start_coordinate' => '(21.50, 39.600)',
            'end_time' => '2024-01-15 10:15:00',
            'end_location' => 'الرياض، حي النرجس',
            'end_odometer' => '5120',
            'end_coordinate' => '(21.50, 39.600)',
            'driver' => 'أحمد محمد',
            'distance' => '0 Km',
            'total_distance' => '120.5 Km',
            'running' => '0s',
            'idle' => '15min',
            'work' => '15min',
            'inactive' => '0s',
            'stop' => '0s',
            'speed_avg' => 0,
            'speed_max' => 0,
            'over_speed' => 0,
            'alerts' => 0,
            'status_color' => '#FFFF00'  // أصفر (Idle)
        ],
        
        // ... المزيد من الرحلات
    }
}
```

---

## 📊 ملخص تدفق البيانات

```
1. devices (قاعدة البيانات الرئيسية)
   ↓
2. traccar_devices (قاعدة البيانات الرئيسية)
   ↓
3. positions_{traccar_device_id} (قاعدة بيانات أخرى)
   ↓
4. DeviceHistory (معالجة وتجميع)
   ↓
5. companies, branches, device_groups, user_drivers, events (معلومات إضافية)
   ↓
6. TripSummaryReport::getTable() (بناء البيانات النهائية)
   ↓
7. Blade Template (عرض البيانات)
```

---

## 🔑 النقاط المهمة

1. **المواضع (Positions)** موجودة في **قاعدة بيانات منفصلة**، واسم الجدول هو `positions_{traccar_device_id}`
2. **DeviceHistory** يقوم بمعالجة المواضع وتجميعها في مجموعات (drive/stop) وحساب الإحصائيات
3. **المعلومات الإضافية** (company, branch, department, driver) تُجلب من جداول منفصلة
4. **الرحلات (Trips)** هي مجموعات من نوع `drive` في `DeviceHistory`
5. **الأداء** محسّن باستخدام AJAX - الرحلات تُحمّل فقط عند الطلب

---

## 📝 ملاحظات

- جميع المواضع تُجلب من جدول واحد (`positions_{traccar_device_id}`)
- المسافة تُحسب من عمود `distance` في جدول المواضع أو باستخدام Haversine formula
- الإحصائيات (distance, speed, duration) تُحسب تلقائياً بواسطة `DeviceHistory`
- الألوان (status colors) تُحدد بناءً على نوع المجموعة (drive/stop/idle)

