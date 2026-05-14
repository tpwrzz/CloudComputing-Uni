![create bucket](l4-screenshots/image.png)
![created private bucket](l4-screenshots/image-1.png)

![create dir avatars on public bucket](l4-screenshots/image-2.png)
![upload user1](l4-screenshots/image-3.png)

### install and configure aws cli
![config aws cli](l4-screenshots/image-4.png)
![upload user2](l4-screenshots/image-5.png)
![upload logo](l4-screenshots/image-6.png)
![upload content in private](l4-screenshots/image-7.png)

![open user1 png](l4-screenshots/image-8.png)

![try open private activity log](l4-screenshots/image-9.png)

![enable versioning public bucket](l4-screenshots/image-10.png)
![enable versioning private bucke](l4-screenshots/image-11.png)

![logo v1](l4-screenshots/image-12.png)
![upload new logo](l4-screenshots/image-13.png)

![versions of logo](l4-screenshots/image-14.png)

![lifecycle for private bucket](l4-screenshots/image-15.png)

![create web bucket](l4-screenshots/image-16.png)

![create properties](l4-screenshots/image-17.png)

![upload web files](l4-screenshots/image-18.png)
![check web site](l4-screenshots/image-19.png)

# Лабораторная работа №4. Облачное хранилище данных. Amazon S3

## Описание лабораторной работы

### Постановка задачи

Познакомиться с сервисом Amazon S3, отработать основные операции с объектным хранилищем:
создание бакетов, загрузку объектов через консоль и CLI, настройку версионирования,
Lifecycle-правил и статического веб-хостинга.

### Цель и основные этапы работы

Цель — получить практические навыки работы с Amazon S3 и понять концепцию объектного
хранилища, его отличия от блочного и файлового.

Этапы работы:

1. Подготовка локальной структуры файлов
2. Создание публичного и приватного бакетов
3. Загрузка объектов через AWS Management Console
4. Настройка и использование AWS CLI для загрузки объектов
5. Проверка доступа к публичным и приватным объектам
6. Включение версионирования и загрузка новой версии объекта
7. Создание Lifecycle-правил для приватного бакета
8. Создание статического веб-сайта на базе S3

## Практическая часть

### Шаг 1. Подготовка

Регион установлен на `west-1` (N.Virginia).

Локально создана следующая структура каталогов и файлов:

    s3-lab/
    ├── public/
    │   ├── avatars/
    │   │   ├── user1.jpg
    │   │   └── user2.jpg
    │   └── content/logo.png
    ├── private/
    │   └── logs/
    │       └── activity.csv
    └── README.md



### Шаг 2. Создание бакетов

#### Публичный бакет `cc-lab4-pub`

Создан бакет со следующими настройками:
- Region: `eu-central-1`
- Object Ownership: ACLs enabled
- Block all public access: **отключено** (разрешена публичность)
- Предупреждение подтверждено

![Создание публичного бакета](l4-screenshots/image.png)

**Что означает опция "Block all public access" и зачем нужна данная настройка?**

"Block all public access" — это защитная настройка, которая запрещает любые политики
или ACL, делающие содержимое бакета публично доступным. По умолчанию она включена
для всех новых бакетов — это правильное и безопасное поведение.

Для публичного бакета (например, хранения аватаров пользователей, которые должны
отображаться в браузере) эту настройку необходимо отключить. Для приватного бакета
(логи, резервные копии, служебные данные) её нужно оставить включённой — тогда даже
если кто-то случайно выставит объект с ACL `public-read`, настройка заблокирует это
на уровне бакета.

**Чем отличаются два способа управления доступом (ACL vs Object Ownership Enforced)?**

При **ACL enabled** доступом к каждому объекту можно управлять индивидуально через
Access Control Lists — можно сделать один файл публичным, другой оставить приватным.
Это удобно для простых сценариев, но считается устаревшим подходом.

При **Object Ownership Enforced** (современный подход) ACL полностью отключены.
Весь контроль доступа осуществляется через Bucket Policy и IAM — централизованно
и более предсказуемо. Этот подход рекомендован AWS для новых проектов, так как
исключает случайное открытие объектов через ACL.

В данной работе использован способ с ACL, так как среда AWSAcademy не предоставляет
необходимые права для настройки Bucket Policy в полном объёме.

#### Приватный бакет `cc-lab4-priv`

Создан аналогично, но все настройки оставлены по умолчанию:
Block all public access — **включено**.

![Созданный приватный бакет](l4-screenshots/image-1.png)

### Шаг 3. Загрузка объектов через AWS Management Console

В бакете `cc-lab4-pub` создана директория `avatars/`.

![Создание директории avatars](l4-screenshots/image-2.png)

Загружен файл `user1.jpg` из локальной папки `s3-lab/public/avatars/`.
В разделе `Permissions` при загрузке выбрано `Grant public-read access`.

![Загрузка user1.jpg](l4-screenshots/image-3.png)

**Чем отличается ключ (object key) от имени файла?**

Имя файла — это просто локальное название файла на компьютере (`user1.jpg`).

Ключ объекта (object key) — это уникальный идентификатор объекта внутри бакета S3.
Он включает весь "путь" к файлу, например `avatars/user1.jpg`. В S3 нет настоящих
папок — они эмулируются через префиксы ключей. Когда мы создаём "директорию" `avatars/`
и кладём туда файл, ключ объекта становится `avatars/user1.jpg`. Именно по этому ключу
строится URL объекта и по нему же к нему обращаются через CLI и SDK.



### Шаг 4. Загрузка объектов через AWS CLI

Установлен и настроен AWS CLI с учётными данными AWSAcademy.

![Настройка AWS CLI](l4-screenshots/image-4.png)

Загружен `user2.jpg` в публичный бакет:

```bash
aws s3 cp s3-lab/public/avatars/user2.jpg s3://cc-lab4-pub/avatars/user2.jpg --acl public-read
```

![Загрузка user2.jpg через CLI](l4-screenshots/image-5.png)

Загружен `logo.png` в директорию `content/` публичного бакета:

```bash
aws s3 cp s3-lab/public/content/logo.png s3://cc-lab4-pub/content/logo.png --acl public-read
```

![Загрузка logo.png через CLI](l4-screenshots/image-6.png)

Загружен `activity.csv` в приватный бакет без флага публичности:

```bash
aws s3 cp s3-lab/private/logs/activity.csv s3://cc-lab4-priv/logs/activity.csv
```

![Загрузка activity.csv в приватный бакет](l4-screenshots/image-7.png)

**В чём разница между командами `cp`, `mv` и `sync`? Для чего используется `--acl public-read`?**

`cp` — копирует объект из источника в назначение. Оригинал остаётся на месте.
Работает как для локальных файлов, так и между бакетами S3.

`mv` — перемещает объект: копирует, затем удаляет оригинал. Аналог "вырезать и вставить".

`sync` — синхронизирует содержимое директории или бакета. Копирует только те файлы,
которые отсутствуют в назначении или отличаются от него. Удобно для регулярного
резервного копирования или деплоя статических сайтов.

`--acl public-read` — устанавливает для объекта ACL, разрешающий любому пользователю
интернета читать (скачивать/открывать) этот объект. Без этого флага объект остаётся
приватным даже в публичном бакете.



### Шаг 5. Проверка доступа к объектам

Публичный объект `user1.jpg` успешно открывается по прямому URL:
https://cc-lab4-pub.s3.eu-central-1.amazonaws.com/avatars/user1.jpg

![Публичный объект открывается в браузере](l4-screenshots/image-8.png)

Приватный объект `activity.csv` недоступен — при попытке открыть URL возвращается
ошибка `AccessDenied`.

![Приватный объект недоступен](l4-screenshots/image-9.png)



### Шаг 6. Версионирование объектов

Включено версионирование для обоих бакетов через:
`Properties` → `Bucket Versioning` → `Enable`.

![Версионирование публичного бакета](l4-screenshots/image-10.png)
![Версионирование приватного бакета](l4-screenshots/image-11.png)

Просмотрена первая версия `logo.png`:

![logo.png версия 1](l4-screenshots/image-12.png)

Файл `logo.png` изменён локально и загружен повторно с тем же ключом:

```bash
aws s3 cp s3-lab/public/content/logo.png s3://cc-lab4-pub/content/logo.png --acl public-read
```

![Загрузка новой версии logo.png](l4-screenshots/image-13.png)

На вкладке `Versions` отображаются обе версии объекта:

![Список версий logo.png](l4-screenshots/image-14.png)

**Что произойдёт, если выключить версионирование после его включения?**

Версионирование нельзя полностью отключить — его можно только **приостановить**
(Suspended). При этом:

- все существующие версии объектов сохраняются и остаются доступными
- новые загрузки объектов будут записываться с `VersionId: null`, перезаписывая
  предыдущую "null-версию", если она есть
- возможность восстановления предыдущих версий для новых загрузок теряется

Таким образом, история до момента приостановки не исчезает, но новые изменения
уже не будут версионироваться.



### Шаг 7. Lifecycle-правила для приватного бакета

В приватном бакете создано правило `logs-archive`:
- Префикс: `logs/`
- Actions:
  - Transition → Standard-IA через 30 дней
  - Transition → Glacier Deep Archive через 365 дней
  - Expiration → удалить через 1825 дней (5 лет)

![Lifecycle-правило для приватного бакета](l4-screenshots/image-15.png)

**Что такое Storage Class в Amazon S3 и зачем они нужны?**

Storage Class — это уровень хранения объекта в S3, определяющий баланс между
стоимостью хранения, стоимостью и скоростью доступа.

Основные классы:

| Storage Class | Назначение | Доступ |
||||
| Standard | Часто используемые данные | Мгновенный |
| Standard-IA | Редко используемые, но нужные быстро | Мгновенный, дороже при обращении |
| Glacier Instant Retrieval | Архив с быстрым доступом | Миллисекунды |
| Glacier Deep Archive | Долгосрочный архив | 12–48 часов |

Lifecycle-правила позволяют автоматически переводить объекты между классами
по мере "старения" данных — не нужно делать это вручную. Для логов это особенно
удобно: свежие логи хранятся в Standard для быстрого анализа, через месяц
перемещаются в Standard-IA (дешевле), через год — в Glacier Deep Archive (очень дёшево),
а через 5 лет удаляются автоматически.



### Шаг 8. Статический веб-сайт на базе S3

Создан бакет `cc-lab4-web`:
- Region: `eu-central-1`
- Object Ownership: ACLs enabled
- Block all public access: отключено

![Создание веб-бакета](l4-screenshots/image-16.png)

Включён Static Website Hosting:
`Properties` → `Static website hosting` → `Enable`
- Hosting type: Host a static website
- Index document: `index.html`

![Настройка Static Website Hosting](l4-screenshots/image-17.png)

Файлы веб-сайта загружены в бакет с публичным доступом:

```bash
aws s3 sync ./web/ s3://cc-lab4-web/ --acl public-read
```

![Загрузка файлов сайта](l4-screenshots/image-18.png)

Сайт успешно открывается по URL, указанному в настройках Static website hosting:

![Статический сайт работает](l4-screenshots/image-19.png)



## Список использованных источников

1. AWS Documentation. *Amazon S3 User Guide* —
   [docs.aws.amazon.com/s3](https://docs.aws.amazon.com/s3/)
2. AWS Documentation. *S3 Storage Classes* —
   [aws.amazon.com/s3/storage-classes](https://aws.amazon.com/s3/storage-classes/)
3. AWS Documentation. *Hosting a static website on Amazon S3* —
   [docs.aws.amazon.com/AmazonS3/latest/userguide/WebsiteHosting.html](https://docs.aws.amazon.com/AmazonS3/latest/userguide/WebsiteHosting.html)
4. AWS Documentation. *Managing your storage lifecycle* —
   [docs.aws.amazon.com/AmazonS3/latest/userguide/object-lifecycle-mgmt.html](https://docs.aws.amazon.com/AmazonS3/latest/userguide/object-lifecycle-mgmt.html)
5. Курс AWS Academy. *Cloud Storage* — AWSAcademy LMS



## Вывод

В ходе лабораторной работы были изучены основные возможности Amazon S3 как объектного
хранилища. Получены практические навыки:

- создания бакетов с разными уровнями доступа и понимания разницы между публичным
  и приватным бакетами
- загрузки объектов через консоль AWS и AWS CLI, а также управления правами доступа
  через ACL
- работы с версионированием: S3 сохраняет историю изменений объектов, что защищает
  от случайного удаления или перезаписи
- настройки Lifecycle-правил для автоматического перевода объектов между Storage Class
  по мере их "старения" — это позволяет существенно снизить расходы на хранение
- развёртывания статического веб-сайта без использования серверов

Ключевой вывод: S3 — это не просто "хранилище файлов", а полноценная платформа
с гибким управлением доступом, автоматизацией жизненного цикла данных и встроенным
хостингом статического контента. Разница между объектным, блочным и файловым хранилищем
ощущается именно на практике: в S3 нет настоящих папок, нет частичной перезаписи файла,
зато есть версионирование, глобальная доступность и практически неограниченный масштаб.