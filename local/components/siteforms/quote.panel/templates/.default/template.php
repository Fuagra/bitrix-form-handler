<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

/** @var array $arResult */
/** @var array $arParams */

$catalogUrl = (string)($arParams['CATALOG_URL'] ?? '/catalog/');
?>
<div class="overlay" data-quote-overlay></div>

<aside class="quote-panel" data-quote-panel role="dialog" aria-modal="true"
       aria-labelledby="quote-panel-title" aria-hidden="true">

	<div class="quote-panel__head">
		<div>
			<h2 id="quote-panel-title">Запрос коммерческого предложения</h2>
			<p>Цены и условия рассчитываем под объём, регион и фасовку</p>
		</div>
		<button class="quote-panel__close" type="button" data-quote-close aria-label="Закрыть панель запроса КП">
			<svg class="icon" aria-hidden="true"><use href="#i-close"></use></svg>
		</button>
	</div>

	<div class="quote-panel__body">

		<?php /* Пустое состояние: позиции ещё не добавлены */ ?>
		<div data-quote-empty class="quote-empty">
			<div class="quote-empty__ico" aria-hidden="true">
				<svg class="icon" aria-hidden="true"><use href="#i-cart"></use></svg>
			</div>
			<h3>В запросе пока нет позиций</h3>
			<p class="muted">Добавьте средства из каталога кнопкой «В запрос КП» — или опишите задачу, и технолог подберёт состав сам.</p>
			<a class="btn btn--outline btn--sm" href="<?= htmlspecialcharsbx($catalogUrl) ?>">Перейти в каталог</a>
		</div>

		<?php /* Список добавленных позиций — наполняется из scripts.js */ ?>
		<div data-quote-filled hidden>
			<div class="quote-list" data-quote-list></div>
			<p class="quote-panel__note">Количество указывается ориентировочно — менеджер уточнит фасовку и объём партии при подготовке КП.</p>
		</div>

		<form class="card quote-panel__form" data-validate-form data-quote-form
		      data-form-type="quote_panel" novalidate enctype="multipart/form-data">

			<?php /* honeypot: поле для ботов, ожидается обработчиком */ ?>
			<input type="text" name="website" tabindex="-1" autocomplete="off" class="visually-hidden" aria-hidden="true">

			<h3 class="quote-panel__form-title">Контакты для ответа</h3>

			<div class="form-grid">
				<div class="field">
					<label for="qp-name">Имя <span class="req" aria-hidden="true">*</span></label>
					<input id="qp-name" name="name" type="text" required autocomplete="name" placeholder="Как к вам обращаться">
					<span class="field__error">Укажите имя</span>
				</div>

				<div class="field">
					<label for="qp-company">Компания <span class="req" aria-hidden="true">*</span></label>
					<input id="qp-company" name="company" type="text" required autocomplete="organization" placeholder="Название предприятия">
					<span class="field__error">Укажите компанию</span>
				</div>

				<div class="field">
					<label for="qp-inn">ИНН</label>
					<input id="qp-inn" name="inn" type="text" inputmode="numeric" autocomplete="off"
					       placeholder="10 или 12 цифр" data-validate="inn" maxlength="12">
					<span class="field__error">ИНН состоит из 10 или 12 цифр</span>
				</div>

				<div class="field">
					<label for="qp-phone">Телефон <span class="req" aria-hidden="true">*</span></label>
					<input id="qp-phone" name="phone" type="tel" required autocomplete="tel"
					       placeholder="+7 (___) ___-__-__" data-validate="phone">
					<span class="field__error">Введите корректный номер телефона</span>
				</div>

				<div class="field">
					<label for="qp-email">E-mail <span class="req" aria-hidden="true">*</span></label>
					<input id="qp-email" name="email" type="email" required autocomplete="email"
					       placeholder="name@company.ru" data-validate="email">
					<span class="field__error">Введите корректный e-mail</span>
				</div>

				<div class="field">
					<label for="qp-industry">Отрасль <span class="req" aria-hidden="true">*</span></label>
					<select id="qp-industry" name="industry" required>
						<option value="">Выберите отрасль</option>
						<?php foreach ($arResult['INDUSTRIES'] as $industry): ?>
							<option value="<?= htmlspecialcharsbx($industry) ?>"><?= htmlspecialcharsbx($industry) ?></option>
						<?php endforeach; ?>
					</select>
					<span class="field__error">Выберите отрасль</span>
				</div>

				<div class="field">
					<label for="qp-task">Задача или тип загрязнения</label>
					<input id="qp-task" name="task" type="text" placeholder="Например: молочный камень в пастеризаторе">
				</div>

				<div class="field field--full">
					<label for="qp-products">Интересующие товары</label>
					<textarea id="qp-products" name="products" data-quote-products
					          placeholder="Позиции подставятся автоматически из списка запроса"></textarea>
					<span class="field__hint">Можно дополнить список вручную — например, указать нужную фасовку.</span>
				</div>

				<?php /* Всё до кнопки отправки включительно лежит ВНУТРИ .form-grid:
				         это сетка, и элементы с field--full растягиваются на всю
				         ширину именно как её ячейки. Снаружи раскладка ломается. */ ?>
					<fieldset class="field field--full fieldset-reset">
					<legend>Требуемые документы</legend>
					<div class="checks">
						<?php foreach ($arResult['DOC_TYPES'] as $i => $doc): ?>
							<?php /* name="docs[]", а не "docs": иначе PHP оставит только
							         последнюю отмеченную галочку, и в заявку попадёт
							         один документ вместо всех выбранных. */ ?>
							<label class="check check--box" for="qp-doc-<?= $i ?>">
								<input id="qp-doc-<?= $i ?>" type="checkbox" name="docs[]" value="<?= htmlspecialcharsbx($doc) ?>">
								<span><?= htmlspecialcharsbx($doc) ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>

				<div class="field field--full">
					<label for="qp-comment">Комментарий</label>
					<textarea id="qp-comment" name="comment" placeholder="Объём партии, регион отгрузки, действующее средство, сроки"></textarea>
				</div>

				<div class="field field--full">
					<label for="qp-file">Прикрепить файл</label>
					<input id="qp-file" name="attachment" type="file" accept=".xlsx,.xls,.doc,.docx,.pdf" data-file-input>
					<span class="field__hint" data-file-hint>XLSX, DOC/DOCX или PDF, до 10 МБ — например, спецификация или список позиций.</span>
					<span class="field__error">Допустимы XLSX, DOC/DOCX, PDF, размер до 10 МБ</span>
				</div>

				<div class="form-consent field--full">
					<label class="check">
						<input type="checkbox" name="consent" required>
						<span>Согласен на обработку персональных данных в соответствии с
							<a href="<?= htmlspecialcharsbx($arResult['PRIVACY_URL']) ?>" class="link-inline">политикой конфиденциальности</a>
							<span class="req" aria-hidden="true">*</span>
						</span>
					</label>
					<span class="field__error">Без согласия мы не сможем обработать заявку</span>
				</div>

				<div class="form-status" data-form-status role="alert">
					<svg class="icon icon-sm" aria-hidden="true"><use href="#i-alert"></use></svg>
					<span>Проверьте отмеченные поля — не все обязательные данные заполнены.</span>
				</div>

				<button class="btn btn--primary btn--wide field--full" type="submit">Отправить запрос</button>
			</div>

			<div class="form-success" data-form-success role="status">
				<div class="form-success__mark" aria-hidden="true">
					<svg class="icon"><use href="#i-check"></use></svg>
				</div>
				<h3>Запрос принят</h3>
				<p class="muted">Менеджер отправит коммерческое предложение и документы в течение 30 минут рабочего времени.</p>
				<?php /* Номер заявки подставляет скрипт после ответа сервера.
				         Заранее его не печатаем: в вёрстке там стояла заглушка,
				         а показывать выдуманный номер — вводить в заблуждение. */ ?>
				<span class="mono" data-lead-number></span>
			</div>
		</form>
	</div>
</aside>
