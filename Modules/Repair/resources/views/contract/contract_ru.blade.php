<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shartnoma - {{ $contract->number }}</title>
</head>
<body>
<div class="main">
    <div class="head">
        <div class="headtext2" style="text-align: center; font-weight: bold; font-size: 12.5px"><div class="number">ДОГОВОР №{{ $contract->number }}</div></div>
        <div class="headtext2" style="text-align: center; font-weight: bold; font-size: 12.5px"><div class="number">ОКАЗАНИЯ УСЛУГ ПО РЕМОНТУ И СЕРВИСНОМУ
                ОБСЛУЖИВАНИЮ </div></div>
    </div>
    <br>
    <div style="width: 100%; position: relative;">
        <div style="float: left; text-align: left; width: 50%; font-size: 12.5px">г. Самарканд</div>
        <div style="float: right; text-align: right; width: 50%; font-size: 12.5px"> «{{ \Carbon\Carbon::parse($contract->date)->translatedFormat('d') }}» {{ \Carbon\Carbon::parse($contract->date)->translatedFormat('F') }} {{ $contract->date->format('Y') }} г.</div>
        <div style="clear: both;"></div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">{{ $contract->contragent->name }} именуемое в дальнейшем «Заказчик», и ООО
                «Sam Elektrohisoblagich»,, в лице директора Халимова Ж.А., именуемое в дальнейшем «Исполнитель»,
                действующего на основании Устава с другой стороны, каждое по отдельности именуемое Сторона, заключили
                настоящий Договор о нижеследующем:
            </span>
        </div>
    </div>
    <br>
    <div class="head">
        <div class="headtext2" style="margin: auto; text-align: center;"><div style="font-weight: bold; font-size: 12.5px" class="number">1. Предмет договора.</div>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">1.1. Исполнитель обязуется выполнить работы (оказать услуги) по техническому
                обслуживанию и ремонту счетчиков электрической энергии, произведенных на заводе в Китае «Shenzhen
                Kaifa Technology (Chengdu) Co., Ltd» (далее оборудование) предоставленного Заказчиком.
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">1.2.	Заказчик обязуется оплатить работы Исполнителя по расценкам, действующим на дату ремонта.</span>
        </div>
    </div>
    <br>
    <div class="head">
        <div class="headtext2" style="margin: auto; text-align: center;"><div style="font-weight: bold; font-size: 12.5px" class="number">2. Взаимоотношения Сторон.</div></div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">2.1. Сторона настоящего Договора не вправе распоряжаться имуществом другой Стороны.</span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">2.2. Настоящий Договор не может являeться препятствием для выполнения Сторонами своих
                обязательств по другим Договорам, заключенным как Сторонами между собой, так и с третьими лицами.
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">2.3. Стороны не несут ответственности за деловые операции друг друга с третьей стороной.</span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">2.4. Исполнитель вправе привлекать для выполнения работ третьих лиц, если не имеет технической
                возможности выполнить определенный вид работ в ходе ремонта и обслуживания техники. На согласованную
                стоимость это не влияет.
            </span>
        </div>
    </div>
    <br>
    <div class="head">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <div class="number" style="font-size: 12.5px; font-weight: bold">3. Порядок технического обслуживания, сроки и порядок расчетов.</div>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.1. При сдаче в ремонт Заказчиком оборудования, заказчик должен  предоставить Акт о снятии счетчика,
                составленного местным предприятием электрических сетей, с указанием адреса откуда снят счетчик и
                последнего показания счетчика (если на дисплее оно отображается).
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.2. При этом Исполнитель обязан провести платную диагностику. Срок диагностики не превышает 3-х
                рабочих дней
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.3. После проведения диагностики Исполнитель обязан проинформировать Заказчика о возможности ремонта,
                сроков и стоимости ремонта
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.4. В случае согласия на ремонт Исполнитель выставляет счет на оплату и обязуется произвести работы
                в срок не более 15 рабочих дней, если не требуется заказ запчастей. Заказчик обязуется оплатить
                выставленный счет в течение 3-х рабочих дней после его получения.
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.5. Если требуется заказ запчастей из другого города/региона/страны сроки согласовываются
                дополнительно.
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.6. После выполнения работ Заказчик путем самовывоза забирает отремонтированное оборудование и
                соответствующие документы (акт выполненных работ, гарантийный талон, счет на оплату).
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.7. Цена работ по настоящему Договору определяется Исполнителем исходя из стандартной розничной
                цены, действующей на момент заключения настоящего договора
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">3.8. Оплата по работам и запчастям осуществляется наличными, банковской картой денежных средств
                на расчетный счет Исполнителя в течение 3-х рабочих дней, после получения счета на оплату. Работы
                осуществляются на условиях 100% предоплаты работ по ремонту и стоимости запчастей.
            </span>
        </div>
    </div>
    <br>
    <div class="head">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <div style="font-weight: bold; font-size: 12.5px" class="number">4. Гарантийные обязательства. Ответственность.</div>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">4.1.	Исполнитель гарантирует работоспособность отремонтированного оборудования в течение 3
                (трёх) месяцев. Если в течение гарантийного срока в счетчике будут обнаружены неисправности, то он
                возвращается Исполнителю при условии сохранности пломб оборудования.
                <br>За оборудование, у которых монтаж, эксплуатация, транспортировка и хранение велись с нарушением
                требований эксплуатационной документации и имеющие механические повреждения, Исполнитель ответственности
                не несет.
                Гарантии не распространяются в случаях:<br>
                <span>- подачи сетевого напряжения выше 275V;</span>
                <br>
                <span>- прогара коробки клеммных зажимов и/или корпуса счетчика.</span>

            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">4.2. В случае выхода из строя отремонтированного оборудования по вине Исполнителя, то
                Исполнитель обязуется отремонтировать неисправное оборудование в течение 5 дней с момента получения
                данного оборудования, в случае если не требуется заказ запчастей. Если требуется заказ запчастей,
                сроки согласовываются дополнительно. При несогласии со сроками гарантийного ремонта Заказчик вправе
                вернуть оплаченные за ремонт денежные средства.
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">4.3. В случае ненадлежащего выполнения взаимных обязательств Стороны несут ответственность в
                соответствии с действующим законодательством.
            </span>
        </div>
    </div>
    <br>
    <div class="head">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <div class="number" style="font-weight: bold; font-size: 12.5px">5. Форс-мажор.</div>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">5.1. Ни одна из Сторон не несет ответственности за полное или частичное невыполнение своих
                обязательств по Договору, если это невыполнение произошло вследствие наводнения, пожара,
                землетрясения, транспортной катастрофы, забастовок, введения военного положения, а также войны и
                военных действий, возникших после подписания настоящего Договора.
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">5.2.	Если одно из вышеупомянутых обстоятельств повлияет на выполнение настоящего Договора в течение
                времени его действия, срок технического обслуживания по Договору продлевается на время действия
                обстоятельств.
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">5.3. Сторона, для которой выполнение обязательств стало невозможным, должна в течение 5-ти суток
                проинформировать в письменной форме другую сторону о начале, продолжительности и времени прекращения,
                упомянутых выше обстоятельствах.
            </span>
        </div>
    </div>
    <br>
    <div class="head">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <div class="number" style="font-weight: bold; font-size: 12.5px">6. Разрешение споров.</div>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">6.1. Во всем остальном, что не предусмотрено настоящим Договором, Стороны руководствуются действующим
                законодательством Республики Узбекистан. За неисполнение или ненадлежащее исполнение своих обязанностей,
                предусмотренных настоящим Договором, стороны несут ответственность, предусмотренную законодательством
                Республики Узбекистан.
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">6.2. Все споры и разногласия между Сторонами, которые могут возникнуть по настоящему Договору, если
                они не будут разрешены путем переговоров, могут быть переданы на рассмотрение Арбитражного суда г.
                Самарканд в соответствии с законодательством Республики Узбекистан, решение которого будет обязательным
                для выполнения его Сторонами.
            </span>
        </div>
    </div>
    <br>
    <div class="head">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <div class="number" style="font-weight: bold; font-size: 12.5px">7. Конфиденциальность.</div>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">7.1.	Стороны признают, что любая информация, передаваемая друг другу в рамках настоящего Договора,
                является коммерческой тайной.
            </span>
        </div>
    </div>
    <br>
    <div class="head">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <div class="number" style="font-weight: bold; font-size: 12.5px">8. Срок действия и расторжение Договора.</div>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">8.1. Договор вступает в силу с момента его подписания Сторонами и действует до выполнения Исполнителем
                задач по ремонту.
            <br>В случае, если ни одна из Сторон не заявила о его расторжении.
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">8.2. Настоящий Договор может быть расторгнут по соглашению сторон. В этом случае Сторона-инициатор
                расторжения направляет письменное уведомление другой Стороне, которое Стороны обязаны рассмотреть в
                течение 10 (десяти) календарных дней.
            </span>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">8.3. Договор будет считаться расторгнутым после выполнения всех взаимных обязательств и
                урегулирования всех расчетов между Сторонами.
            </span>
        </div>
    </div>
    <br>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">8.4.Настоящий Договор составлен в двух экземплярах, имеющих одинаковую юридическую силу, по одному
                для каждой из Сторон.
            </span>
        </div>
    </div>
    <div class="head">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <div class="number" style="font-weight: bold; font-size: 12.5px">9. Заключительные положения.</div>
        </div>
    </div>
    <div class="block">
        <div class="numtext">
            <span style="font-size: 12.5px; text-align: justify">9.1.	Стороны обязаны письменно извещать друг друга об изменении наименования, банковских реквизитов,
                адресов, номеров телефонов, электронных почт, исполнительного органа, ответственных лиц по Договору
                или о реорганизации не позднее 10 рабочих дней со дня изменения.
            </span>
        </div>
    </div>
    <br>
    <div class="head">
        <div class="headtext2" style="margin: auto; text-align: center;">
            <div class="number" style="font-weight: bold; font-size: 12.5px; text-align: justify">10. Юридические адреса и банковские реквизиты сторон.</div>
        </div>
    </div>
    <div style="width: 100%; margin: 0 auto; padding: 20px;">
        <div style="width: 48%; float: left; margin: 0 1%; box-sizing: border-box;">
            <div style="text-align: center; margin-bottom: 15px; font-size: 12.5px; font-weight: bold">Заказчик</div>
            <div style="font-size: 12.5px; text-align: justify">Ф.И.О: {{ $contract->contragent?->name }}</div>
            <div style="font-size: 12.5px; text-align: justify">Адрес: {{ $contract->contragent?->address }}</div>
            <div style="font-size: 12.5px; text-align: justify">Подпись _______________________________</div>
            <div style="font-size: 12.5px; text-align: justify">Номер тел: {{ $contract->contragent?->phone }}</div>
            <div style="font-size: 12.5px; text-align: justify">Номер электросчетчика: {{ $contract->repair->device->factory_number }}</div>
            <div style="font-size: 12.5px; text-align: justify">Модель: {{ $contract->repair->device->model->name }}</div>
            <br>
            <br>
            <div style="font-size: 12.5px; text-align: justify">Дефект: {{ implode(', ', $contract->repair?->defect??[]) }}</div>
        </div>
        <div style="width: 48%; float: left; margin: 0 1%; box-sizing: border-box;">
            <div style="text-align: center; margin-bottom: 15px; font-size: 12.5px; font-weight: bold">Исполнитель</div>
            <div style="font-size: 12.5px; text-align: justify">{{ $contract->accountNumber->company->name }}</div>
            <div style="font-size: 12.5px; text-align: justify">Адрес: {{ $contract->accountNumber->company->address }}</div>
            <div style="font-size: 12.5px; text-align: justify">Р/с: {{ $contract->accountNumber?->account_number }}</div>
            <div style="font-size: 12.5px; text-align: justify">Банк: {{ $contract->accountNumber?->bank_name  }}</div>
            <div style="font-size: 12.5px; text-align: justify">МФО: {{ $contract->accountNumber?->mfo }}</div>
            <div style="font-size: 12.5px; text-align: justify">ИНН: {{ $contract->accountNumber?->director_tin }}</div>
            <div style="font-size: 12.5px; text-align: justify">ОКЭД: {{ $contract->accountNumber?->oked }}</div>
            <div style="font-size: 12.5px; text-align: justify">Номер тел: {{ $contract->accountNumber?->phone }}</div>
            <div style="font-size: 12.5px; text-align: justify">Директор {{ $contract->accountNumber?->director_name }}</div>
        </div>
        <div style="clear: both;"></div>
    </div>
</div>
</body>
</html>
