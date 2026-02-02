<!-- МОДАЛЬНЫЕ ОКНА ДЛЯ БЫСТРЫХ ДЕЙСТВИЙ -->

<!-- 1. МОДАЛЬНОЕ ОКНО: СОЗДАТЬ ЗАЯВКУ -->
<div id="modal-create-application" class="modal" style="display: none;">
    <div class="modal-overlay" onclick="closeModal('modal-create-application')"></div>
    <div class="modal-container">
        <div class="modal-header">
            <h2 class="modal-title">Создать заявку</h2>
            <button class="modal-close" type="button" onclick="closeModal('modal-create-application')" aria-label="Закрыть">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="form-create-application" class="modal-body">
            <div class="form-grid">
                <!-- Основная информация -->
                <div class="form-section">
                    <h3 class="form-section-title">Основная информация</h3>
                    
                    <div class="form-group">
                        <label>Номер заявки</label>
                        <input type="text" name="app_number" placeholder="Оставьте пусто для автоматической генерации" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Статус заявки <span class="required">*</span></label>
                        <select name="status" class="form-control" required>
                            <option value="new">Не обработана</option>
                            <option value="accepted">Принята</option>
                            <option value="in_progress">В процессе</option>
                            <option value="completed">Выполнена</option>
                            <option value="cancelled">Отменена</option>
                            <option value="cancelled_penalty">Отмена со штрафом</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Город <span class="required">*</span></label>
                        <input type="text" name="city" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Дата и время поездки <span class="required">*</span></label>
                        <input type="datetime-local" name="trip_date" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Тип услуги</label>
                        <select name="service_type" class="form-control">
                            <option value="">Значение не указано</option>
                            <option value="rent">Аренда</option>
                            <option value="transfer">Трансфер</option>
                            <option value="transfer_airport_to">Трансфер в аэропорт</option>
                            <option value="transfer_airport_from">Трансфер из аэропорта</option>
                            <option value="transfer_city">Трансфер город</option>
                            <option value="transfer_railway">Трансфер ж/д вокзал</option>
                            <option value="remote_area">Отдаленный район</option>
                            <option value="other">Иное</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Тип тарифа</label>
                        <select name="tariff_type" class="form-control">
                            <option value="">Значение не указано</option>
                            <option value="standard">Стандарт</option>
                            <option value="comfort">Комфорт</option>
                            <option value="business">Бизнес</option>
                            <option value="representative">Представительский</option>
                            <option value="crossover">Кроссовер</option>
                            <option value="minivan_5">Минивэн - 5</option>
                            <option value="minivan_6">Минивэн - 6</option>
                            <option value="minibus_8">Микроавтобус - 8</option>
                            <option value="minibus_10">Микроавтобус 10</option>
                            <option value="minibus_14">Микроавтобус - 14</option>
                            <option value="minibus_16">Микроавтобус - 16</option>
                            <option value="minibus_18">Микроавтобус - 18</option>
                            <option value="minibus_24">Микроавтобус - 24</option>
                            <option value="bus_35">Автобус - 35</option>
                            <option value="bus_44">Автобус - 44</option>
                            <option value="bus_50">Автобус - 50</option>
                            <option value="other">Иное</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Часы аренды</label>
                        <input type="number" name="rental_hours" class="form-control" value="0" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label>Кол-во часов для отмены</label>
                        <input type="number" name="cancellation_hours" class="form-control" value="0" min="0">
                    </div>
                </div>
                
                <!-- Заказчик -->
                <div class="form-section">
                    <h3 class="form-section-title">Информация о заказчике</h3>
                    
                    <div class="form-group">
                        <label>ФИО заказчика <span class="required">*</span></label>
                        <input type="text" name="customer_name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Телефон заказчика <span class="required">*</span></label>
                        <input type="tel" name="customer_phone" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Сумма доп. услуг</label>
                        <input type="number" name="additional_services_sum" class="form-control" value="0" step="0.01" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label>Рейс прибытия</label>
                        <input type="text" name="arrival_flight" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Текст таблички</label>
                        <input type="text" name="plate_text" class="form-control">
                    </div>
                </div>
                
                <!-- Маршрут -->
                <div class="form-section full-width">
                    <h3 class="form-section-title">Маршрут</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Точка А - Город <span class="required">*</span></label>
                            <input type="text" name="point_a_city" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Точка А - Адрес <span class="required">*</span></label>
                            <input type="text" name="point_a_address" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Точка Б - Город <span class="required">*</span></label>
                            <input type="text" name="point_b_city" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Точка Б - Адрес <span class="required">*</span></label>
                            <input type="text" name="point_b_address" class="form-control" required>
                        </div>
                    </div>
                    
                    <div id="additional-routes"></div>
                    <button type="button" class="btn-secondary" onclick="addRoutePoint()">
                        <i class="fas fa-plus"></i>
                        Добавить точку маршрута
                    </button>
                </div>
                
                <!-- Пассажиры -->
                <div class="form-section full-width">
                    <h3 class="form-section-title">Пассажиры</h3>
                    <div id="passengers-list"></div>
                    <button type="button" class="btn-secondary" onclick="addPassenger()">
                        <i class="fas fa-plus"></i>
                        Добавить пассажира
                    </button>
                </div>
                
                <!-- Юр. лица -->
                <div class="form-section">
                    <h3 class="form-section-title">Юридические лица</h3>
                    
                    <div class="form-group">
                        <label>Заказчик (компания)</label>
                        <select name="customer_company_id" class="form-control">
                            <option value="">Не указано</option>
                            <!-- Динамически загружается из БД -->
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Стоимость заказа для заказчика</label>
                        <input type="number" name="customer_cost" class="form-control" value="0" step="0.01" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label>Исполнитель (компания)</label>
                        <select name="executor_company_id" class="form-control">
                            <option value="">Не указано</option>
                            <!-- Динамически загружается из БД -->
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Стоимость исполнителя</label>
                        <input type="number" name="executor_cost" class="form-control" value="0" step="0.01" min="0">
                    </div>
                </div>
                
                <!-- Комментарии -->
                <div class="form-section">
                    <h3 class="form-section-title">Комментарии и примечания</h3>
                    
                    <div class="form-group">
                        <label>Примечание</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Комментарий менеджера</label>
                        <textarea name="manager_comment" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Внутренний комментарий</label>
                        <textarea name="internal_comment" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                
                <!-- Файлы -->
                <div class="form-section full-width">
                    <h3 class="form-section-title">Файлы заказа</h3>
                    <div class="form-group">
                        <label>Прикрепить файлы (до 10)</label>
                        <input type="file" name="files[]" class="form-control" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                    </div>
                </div>

                <!-- Назначение (водитель/авто) -->
                <div class="form-section full-width">
                    <h3 class="form-section-title">Назначение</h3>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Водитель</label>
                            <div class="input-with-action">
                                <select name="driver_id" id="application_driver_id" class="form-control">
                                    <option value="">Не назначен</option>
                                </select>
                                <button type="button" class="btn-secondary btn-icon" onclick="openDriverFromApplication()" aria-label="Добавить водителя">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Автомобиль</label>
                            <select name="vehicle_id" id="application_vehicle_id" class="form-control">
                                <option value="">Не выбрано</option>
                            </select>
                        </div>
                    </div>

                    <button type="button" class="btn-secondary" onclick="openDriverFromApplication()">
                        <i class="fas fa-plus"></i>
                        Добавить водителя
                    </button>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('modal-create-application')">
                    <i class="fas fa-times"></i>
                    Отмена
                </button>
                <button type="submit" class="btn-primary" data-loading-text="Загрузка...">
                    <i class="fas fa-paper-plane"></i>
                    Передать заявку
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 2. МОДАЛЬНОЕ ОКНО: ДОБАВИТЬ ВОДИТЕЛЯ -->
<div id="modal-create-driver" class="modal" style="display: none;">
    <div class="modal-overlay" onclick="closeModal('modal-create-driver')"></div>
    <div class="modal-container modal-lg">
        <div class="modal-header">
            <h2 class="modal-title">Добавить водителя</h2>
            <button class="modal-close" type="button" onclick="closeModal('modal-create-driver')" aria-label="Закрыть">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="form-create-driver" class="modal-body" enctype="multipart/form-data">
            <div class="form-grid">
                <!-- Основная информация -->
                <div class="form-section">
                    <h3 class="form-section-title">Основная информация</h3>
                    
                    <div class="form-group">
                        <label>Компания <span class="required">*</span></label>
                        <select name="company_id" class="form-control" required>
                            <option value="">Выберите компанию</option>
                            <!-- Динамически загружается из БД -->
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Фамилия водителя <span class="required">*</span></label>
                        <input type="text" name="last_name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Имя водителя <span class="required">*</span></label>
                        <input type="text" name="first_name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Отчество водителя</label>
                        <input type="text" name="middle_name" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Телефон водителя <span class="required">*</span></label>
                        <input type="tel" name="phone" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Дополнительный телефон</label>
                        <input type="tel" name="additional_phone" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>E-mail адрес</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>ID водителя в системе поставщика</label>
                        <input type="text" name="external_id" class="form-control">
                    </div>
                </div>
                
                <!-- iDriver & Доступ -->
                <div class="form-section">
                    <h3 class="form-section-title">iDriver & Доступ</h3>
                    
                    <div class="form-group">
                        <label>Логин для iDriver</label>
                        <input type="text" name="idrivver_login" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Пароль для iDriver</label>
                        <input type="password" name="idrivver_password" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Статус <span class="required">*</span></label>
                        <select name="status" class="form-control" required>
                            <option value="active">Активен</option>
                            <option value="inactive">Неактивен</option>
                            <option value="on_leave">В отпуске</option>
                        </select>
                    </div>
                </div>
                
                <!-- Местоположение -->
                <div class="form-section">
                    <h3 class="form-section-title">Местоположение</h3>
                    
                    <div class="form-group">
                        <label>Местонахождение (город) <span class="required">*</span></label>
                        <input type="text" name="city" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Регион проживания (микрорайон)</label>
                        <input type="text" name="region" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Адрес регистрации (Город, улица, дом, квартира)</label>
                        <textarea name="address" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                
                <!-- Паспортные данные -->
                <div class="form-section">
                    <h3 class="form-section-title">Паспортные данные</h3>
                    
                    <div class="form-group">
                        <label>Серия и номер паспорта</label>
                        <input type="text" name="passport_series_number" class="form-control" placeholder="0000 000000">
                    </div>
                    
                    <div class="form-group">
                        <label>Кем выдан</label>
                        <input type="text" name="passport_issued_by" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Дата выдачи</label>
                        <input type="date" name="passport_issue_date" class="form-control">
                    </div>
                </div>
                
                <!-- Права -->
                <div class="form-section">
                    <h3 class="form-section-title">Водительские права</h3>
                    
                    <div class="form-group">
                        <label>Категория прав</label>
                        <select name="license_categories[]" class="form-control" multiple>
                            <option value="A">A - Мотоциклы</option>
                            <option value="B">B - Легковые автомобили</option>
                            <option value="C">C - Грузовые автомобили</option>
                            <option value="D">D - Автобусы</option>
                            <option value="E">E - Прицепы</option>
                        </select>
                        <small class="form-text text-muted">Удерживайте Ctrl для выбора нескольких категорий</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Номер лицензии</label>
                        <input type="text" name="license_number" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Дата окончания прав</label>
                        <input type="date" name="license_expiry_date" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Дата окончания мед. справки</label>
                        <input type="date" name="medical_check_expiry_date" class="form-control">
                    </div>
                </div>
                
                <!-- График & Комментарий -->
                <div class="form-section">
                    <h3 class="form-section-title">График & Комментарий</h3>
                    
                    <div class="form-group">
                        <label>График</label>
                        <input type="text" name="schedule" class="form-control" placeholder="Например: 5/2, с 9:00 до 18:00">
                    </div>
                    
                    <div class="form-group">
                        <label>Комментарий к водителю</label>
                        <textarea name="comments" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                
                <!-- Фото -->
                <div class="form-section">
                    <h3 class="form-section-title">Фотографии</h3>
                    
                    <div class="form-group">
                        <label>Фотография водителя</label>
                        <input type="file" name="photo" class="form-control" accept="image/*">
                        <small class="form-text text-muted">Загрузите фото водителя (JPEG, PNG)</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Дополнительные фотографии</label>
                        <input type="file" name="additional_photos[]" class="form-control" accept="image/*" multiple>
                        <small class="form-text text-muted">Можно выбрать несколько файлов</small>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('modal-create-driver')">
                    <i class="fas fa-times"></i>
                    Отмена
                </button>
                <button type="submit" class="btn-primary" data-loading-text="Загрузка...">
                    <i class="fas fa-check"></i>
                    Сохранить
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 3. МОДАЛЬНОЕ ОКНО: ДОБАВИТЬ АВТОМОБИЛЬ -->
<div id="modal-create-vehicle" class="modal" style="display: none;">
    <div class="modal-overlay" onclick="closeModal('modal-create-vehicle')"></div>
    <div class="modal-container">
        <div class="modal-header">
            <h2 class="modal-title">Добавить автомобиль</h2>
            <button class="modal-close" type="button" onclick="closeModal('modal-create-vehicle')" aria-label="Закрыть">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="form-create-vehicle" class="modal-body">
            <div class="form-grid">
                <div class="form-section">
                    <h3 class="form-section-title">Основная информация</h3>
                    
                    <div class="form-group">
                        <label>Компания</label>
                        <select name="company_id" class="form-control">
                            <option value="">Не указано</option>
                            <!-- Динамически загружается из БД -->
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Марка <span class="required">*</span></label>
                        <input type="text" name="brand" class="form-control" list="brands-list" required>
                        <datalist id="brands-list">
                            <option value="Toyota">
                            <option value="Mercedes-Benz">
                            <option value="BMW">
                            <option value="Audi">
                            <option value="Volkswagen">
                            <option value="Ford">
                            <option value="Hyundai">
                            <option value="Kia">
                            <option value="Nissan">
                            <option value="Mazda">
                            <option value="Skoda">
                            <option value="Renault">
                            <option value="Peugeot">
                            <option value="Citroen">
                            <option value="GAZ">
                            <option value="PAZ">
                            <option value="ЛИАЗ">
                            <option value="НЕФАЗ">
                        </datalist>
                    </div>
                    
                    <div class="form-group">
                        <label>Модель <span class="required">*</span></label>
                        <input type="text" name="model" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Класс</label>
                        <select name="class" class="form-control">
                            <option value="">Значение не указано</option>
                            <option value="standard">Стандарт</option>
                            <option value="comfort">Комфорт</option>
                            <option value="business">Бизнес</option>
                            <option value="representative">Представительский</option>
                            <option value="crossover">Кроссовер</option>
                            <option value="minivan_5">Минивэн - 5</option>
                            <option value="minivan_6">Минивэн - 6</option>
                            <option value="minibus_8">Микроавтобус - 8</option>
                            <option value="minibus_10">Микроавтобус 10</option>
                            <option value="minibus_14">Микроавтобус - 14</option>
                            <option value="minibus_16">Микроавтобус - 16</option>
                            <option value="minibus_18">Микроавтобус - 18</option>
                            <option value="minibus_24">Микроавтобус - 24</option>
                            <option value="bus_35">Автобус - 35</option>
                            <option value="bus_44">Автобус - 44</option>
                            <option value="bus_50">Автобус - 50</option>
                            <option value="other">Иное</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>ID машины в системе поставщика</label>
                        <input type="text" name="external_system_id" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Гос. номер <span class="required">*</span></label>
                        <input type="text" name="license_plate" class="form-control" placeholder="A000AA 777" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Год выпуска <span class="required">*</span></label>
                        <input type="number" name="year" class="form-control" min="1980" max="2026" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Количество пассажирских мест <span class="required">*</span></label>
                        <input type="number" name="passenger_seats" class="form-control" min="2" max="75" value="4" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Статус <span class="required">*</span></label>
                        <select name="status" class="form-control" required>
                            <option value="available">На ходу</option>
                            <option value="repair">В ремонте</option>
                            <option value="damaged">Битый</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3 class="form-section-title">Внешний вид</h3>
                    
                    <div class="form-group">
                        <label>Тип салона</label>
                        <select name="interior_type" class="form-control">
                            <option value="">Не указано</option>
                            <option value="fabric">Ткань</option>
                            <option value="velour">Велюр</option>
                            <option value="vinyl">Винил</option>
                            <option value="artificial_leather">Искусственная кожа</option>
                            <option value="leather">Кожа</option>
                            <option value="leather_wood">Кожа + отделка деревом</option>
                            <option value="leather_chrome">Кожа + хромовая обшивка</option>
                            <option value="alcantara">Алькантара (искусственная замша)</option>
                            <option value="carpet">Карпет</option>
                            <option value="combined">Комбинированный</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Цвет салона</label>
                        <select name="interior_color" class="form-control">
                            <option value="">Не указано</option>
                            <option value="white">Белый</option>
                            <option value="light">Светлый</option>
                            <option value="beige">Бежевый</option>
                            <option value="brown">Коричневый</option>
                            <option value="gray">Серый</option>
                            <option value="dark">Темный</option>
                            <option value="black">Черный</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Цвет кузова</label>
                        <select name="body_color" class="form-control">
                            <option value="">Не указано</option>
                            <option value="white">Белый</option>
                            <option value="black">Черный</option>
                            <option value="silver">Серебристый</option>
                            <option value="gray">Серый</option>
                            <option value="beige">Бежевый</option>
                            <option value="brown">Коричневый</option>
                            <option value="gray_brown">Серо-коричневый</option>
                            <option value="red">Красный</option>
                            <option value="blue">Синий</option>
                            <option value="green">Зеленый</option>
                            <option value="orange">Оранжевый</option>
                            <option value="gold">Золотой</option>
                            <option value="purple">Фиолетовый</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Фото автомобиля (до 10)</label>
                        <input type="file" name="photos[]" class="form-control" multiple accept=".jpg,.jpeg,.png">
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('modal-create-vehicle')">
                    <i class="fas fa-times"></i>
                    Отмена
                </button>
                <button type="submit" class="btn-primary" data-loading-text="Загрузка...">
                    <i class="fas fa-check"></i>
                    Сохранить
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 4. МОДАЛЬНОЕ ОКНО: ДОБАВИТЬ ПОЛЬЗОВАТЕЛЯ -->
<div id="modal-create-user" class="modal" style="display: none;">
    <div class="modal-overlay" onclick="closeModal('modal-create-user')"></div>
    <div class="modal-container modal-sm">
        <div class="modal-header">
            <h2 class="modal-title">Добавить пользователя</h2>
            <button class="modal-close" type="button" onclick="closeModal('modal-create-user')" aria-label="Закрыть">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="form-create-user" class="modal-body">
            <div class="form-group">
                <label>Фамилия <span class="required">*</span></label>
                <input type="text" name="last_name" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label>Имя <span class="required">*</span></label>
                <input type="text" name="first_name" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label>Отчество</label>
                <input type="text" name="patronymic" class="form-control">
            </div>
            
            <div class="form-group">
                <label>Email <span class="required">*</span></label>
                <input type="email" name="email" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label>Телефон</label>
                <input type="tel" name="phone" class="form-control">
            </div>
            
            <div class="form-group">
                <label>Логин <span class="required">*</span></label>
                <input type="text" name="username" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label>Пароль <span class="required">*</span></label>
                <input type="password" name="password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label>Роль <span class="required">*</span></label>
                <select name="role" class="form-control" required>
                    <option value="">Выберите роль</option>
                    <option value="admin">Администратор</option>
                    <option value="manager">Менеджер</option>
                    <option value="driver">Водитель</option>
                    <option value="client">Клиент</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Статус</label>
                <select name="is_active" class="form-control">
                    <option value="1">Активен</option>
                    <option value="0">Неактивен</option>
                </select>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('modal-create-user')">
                    <i class="fas fa-times"></i>
                    Отмена
                </button>
                <button type="submit" class="btn-primary" data-loading-text="Загрузка...">
                    <i class="fas fa-check"></i>
                    Сохранить
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 5. МОДАЛЬНОЕ ОКНО: ДОБАВИТЬ СЧЕТ -->
<div id="modal-create-billing" class="modal" style="display: none;">
    <div class="modal-overlay" onclick="closeModal('modal-create-billing')"></div>
    <div class="modal-container">
        <div class="modal-header">
            <h2 class="modal-title">Создать счет</h2>
            <button class="modal-close" type="button" onclick="closeModal('modal-create-billing')" aria-label="Закрыть">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="form-create-billing" class="modal-body">
            <div class="form-grid">
                <div class="form-section">
                    <h3 class="form-section-title">Основная информация</h3>
                    
                    <div class="form-group">
                        <label>Номер счета</label>
                        <input type="text" name="invoice_number" readonly value="Будет присвоен автоматически" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Заявка <span class="required">*</span></label>
                        <select name="application_id" class="form-control" required>
                            <option value="">Выберите заявку</option>
                            <!-- Заполняется через JavaScript -->
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Сумма <span class="required">*</span></label>
                        <input type="number" name="amount" class="form-control" required min="0" step="0.01">
                    </div>
                    
                    <div class="form-group">
                        <label>Валюта</label>
                        <select name="currency" class="form-control">
                            <option value="RUB">Российский рубль</option>
                            <option value="USD">Доллар США</option>
                            <option value="EUR">Евро</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Статус оплаты</label>
                        <select name="payment_status" class="form-control">
                            <option value="pending">Ожидает оплаты</option>
                            <option value="paid">Оплачен</option>
                            <option value="overdue">Просрочен</option>
                            <option value="cancelled">Отменен</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3 class="form-section-title">Дополнительно</h3>
                    
                    <div class="form-group">
                        <label>Дата оплаты</label>
                        <input type="date" name="payment_date" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Способ оплаты</label>
                        <select name="payment_method" class="form-control">
                            <option value="">Не указан</option>
                            <option value="cash">Наличные</option>
                            <option value="card">Банковская карта</option>
                            <option value="bank_transfer">Банковский перевод</option>
                            <option value="yandex_money">Яндекс.Деньги</option>
                            <option value="qiwi">QIWI</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Комментарий</label>
                        <textarea name="comment" class="form-control" rows="3"></textarea>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('modal-create-billing')">
                    <i class="fas fa-times"></i>
                    Отмена
                </button>
                <button type="submit" class="btn-primary" data-loading-text="Загрузка...">
                    <i class="fas fa-check"></i>
                    Сохранить
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 6. МОДАЛЬНОЕ ОКНО: СОЗДАТЬ ОТЧЕТ -->
<div id="modal-create-report" class="modal" style="display: none;">
    <div class="modal-overlay" onclick="closeModal('modal-create-report')"></div>
    <div class="modal-container">
        <div class="modal-header">
            <h2 class="modal-title">Создать отчет</h2>
            <button class="modal-close" type="button" onclick="closeModal('modal-create-report')" aria-label="Закрыть">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="form-create-report" class="modal-body">
            <div class="form-grid">
                <div class="form-section">
                    <h3 class="form-section-title">Параметры отчета</h3>
                    
                    <div class="form-group">
                        <label>Тип отчета <span class="required">*</span></label>
                        <select name="report_type" class="form-control" required>
                            <option value="">Выберите тип</option>
                            <option value="revenue">Доходы</option>
                            <option value="applications">Заявки</option>
                            <option value="drivers">Водители</option>
                            <option value="vehicles">Транспорт</option>
                            <option value="clients">Клиенты</option>
                            <option value="profitability">Рентабельность</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Период <span class="required">*</span></label>
                        <select name="period" class="form-control" required>
                            <option value="">Выберите период</option>
                            <option value="today">Сегодня</option>
                            <option value="yesterday">Вчера</option>
                            <option value="week">Текущая неделя</option>
                            <option value="month">Текущий месяц</option>
                            <option value="quarter">Текущий квартал</option>
                            <option value="year">Текущий год</option>
                            <option value="custom">Произвольный период</option>
                        </select>
                    </div>
                    
                    <div class="form-group date-range" style="display: none;">
                        <label>С</label>
                        <input type="date" name="date_from" class="form-control">
                    </div>
                    
                    <div class="form-group date-range" style="display: none;">
                        <label>По</label>
                        <input type="date" name="date_to" class="form-control">
                    </div>
                </div>
                
                <div class="form-section">
                    <h3 class="form-section-title">Формат вывода</h3>
                    
                    <div class="form-group">
                        <label>Формат файла</label>
                        <select name="format" class="form-control">
                            <option value="pdf">PDF</option>
                            <option value="excel">Excel</option>
                            <option value="csv">CSV</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Группировка</label>
                        <select name="grouping" class="form-control">
                            <option value="day">По дням</option>
                            <option value="week">По неделям</option>
                            <option value="month">По месяцам</option>
                            <option value="none">Без группировки</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Название отчета</label>
                        <input type="text" name="report_name" class="form-control" placeholder="Название отчета">
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('modal-create-report')">
                    <i class="fas fa-times"></i>
                    Отмена
                </button>
                <button type="submit" class="btn-primary" data-loading-text="Загрузка...">
                    <i class="fas fa-check"></i>
                    Создать отчет
                </button>
            </div>
        </form>
    </div>
</div>

<!-- МОДАЛЬНОЕ ОКНО: СОЗДАТЬ/РЕДАКТИРОВАТЬ КОМПАНИЮ -->
<div id="modal-create-company" class="modal" style="display: none;">
    <div class="modal-overlay" onclick="closeModal('modal-create-company')"></div>
    <div class="modal-container modal-lg">
        <div class="modal-header">
            <h2 class="modal-title">Добавить компанию</h2>
            <button class="modal-close" type="button" onclick="closeModal('modal-create-company')" aria-label="Закрыть">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="form-create-company" class="modal-body">
            <div class="form-grid">
                <!-- Основная информация -->
                <div class="form-section">
                    <h3 class="form-section-title">Основная информация</h3>
                    
                    <div class="form-group">
                        <label>Название компании <span class="required">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Телефон</label>
                        <input type="tel" name="phone" class="form-control" placeholder="+7">
                    </div>
                    
                    <div class="form-group">
                        <label>E-mail</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Адрес</label>
                        <textarea name="address" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                
                <!-- Дополнительная информация -->
                <div class="form-section">
                    <h3 class="form-section-title">Дополнительная информация</h3>
                    
                    <div class="form-group">
                        <label>ИНН</label>
                        <input type="text" name="inn" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Город</label>
                        <input type="text" name="city" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Телефон диспетчера</label>
                        <input type="tel" name="dispatcher_phone" class="form-control" placeholder="+7">
                    </div>
                    
                    <div class="form-group">
                        <label>Имя диспетчера</label>
                        <input type="text" name="dispatcher_name" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_customer" value="1">
                            Является заказчиком
                        </label>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('modal-create-company')">
                    <i class="fas fa-times"></i>
                    Отмена
                </button>
                <button type="submit" class="btn-primary" data-loading-text="Загрузка...">
                    <i class="fas fa-check"></i>
                    Создать
                </button>
            </div>
        </form>
    </div>
</div>

<!-- МОДАЛЬНОЕ ОКНО: СОЗДАТЬ/РЕДАКТИРОВАТЬ СЧЕТ -->
<div id="modal-create-invoice" class="modal" style="display: none;">
    <div class="modal-overlay" onclick="closeModal('modal-create-invoice')"></div>
    <div class="modal-container modal-lg">
        <div class="modal-header">
            <h2 class="modal-title">Создать счет</h2>
            <button class="modal-close" type="button" onclick="closeModal('modal-create-invoice')" aria-label="Закрыть">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="form-create-invoice" class="modal-body">
            <div class="form-grid">
                <!-- Основная информация -->
                <div class="form-section">
                    <h3 class="form-section-title">Основная информация</h3>
                    
                    <div class="form-group">
                        <label>Компания <span class="required">*</span></label>
                        <select name="company_id" class="form-control" required>
                            <option value="">Выберите компанию</option>
                            <!-- Динамически загружается из БД -->
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Сумма <span class="required">*</span></label>
                        <input type="number" name="amount" class="form-control" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Статус</label>
                        <select name="status" class="form-control">
                            <option value="pending">Ожидает оплаты</option>
                            <option value="paid">Оплачен</option>
                            <option value="overdue">Просрочен</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Описание</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                
                <!-- Даты -->
                <div class="form-section">
                    <h3 class="form-section-title">Даты</h3>
                    
                    <div class="form-group">
                        <label>Дата выставления</label>
                        <input type="date" name="issue_date" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Срок оплаты</label>
                        <input type="date" name="due_date" class="form-control">
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('modal-create-invoice')">
                    <i class="fas fa-times"></i>
                    Отмена
                </button>
                <button type="submit" class="btn-primary" data-loading-text="Загрузка...">
                    <i class="fas fa-check"></i>
                    Создать
                </button>
            </div>
        </form>
    </div>
</div>

<!-- МОДАЛЬНОЕ ОКНО: ПРОСМОТР ДЕТАЛЕЙ ЗАЯВКИ -->
<div id="modal-view-application" class="modal" style="display: none;">
    <div class="modal-overlay" onclick="closeModal('modal-view-application')"></div>
    <div class="modal-container modal-lg">
        <div class="modal-header">
            <h2 class="modal-title">Детали заявки</h2>
            <button class="modal-close" type="button" onclick="closeModal('modal-view-application')" aria-label="Закрыть">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="detail-grid">
                <div class="detail-row">
                    <span class="detail-label">Номер заявки:</span>
                    <span class="detail-value" id="detail-app-number">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Дата/Время:</span>
                    <span class="detail-value" id="detail-trip-date">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Статус:</span>
                    <span class="detail-value" id="detail-status">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Пассажир:</span>
                    <span class="detail-value" id="detail-customer">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Телефон:</span>
                    <span class="detail-value" id="detail-phone">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Откуда:</span>
                    <span class="detail-value" id="detail-from">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Куда:</span>
                    <span class="detail-value" id="detail-to">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Водитель:</span>
                    <span class="detail-value" id="detail-driver">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Автомобиль:</span>
                    <span class="detail-value" id="detail-vehicle">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Сумма:</span>
                    <span class="detail-value" id="detail-amount">-</span>
                </div>
                <div class="detail-row full-width">
                    <span class="detail-label">Примечание:</span>
                    <span class="detail-value" id="detail-notes">-</span>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" onclick="closeModal('modal-view-application')">
                <i class="fas fa-times"></i>
                Закрыть
            </button>
        </div>
    </div>
</div>

<!-- УНИВЕРСАЛЬНОЕ МОДАЛЬНОЕ ОКНО ДЛЯ ДЕТАЛЕЙ -->
<div id="detail-modal" class="modal fade" tabindex="-1" style="display: none;">
    <div class="modal-overlay" onclick="detailModals.close()"></div>
    <div class="modal-container modal-lg" style="max-width: 900px; width: 90%;">
        <div class="modal-header">
            <h5 class="modal-title" id="detail-modal-title">Детали</h5>
            <button type="button" class="modal-close" onclick="detailModals.close()" aria-label="Закрыть">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body" id="detail-modal-body">
            <!-- Содержимое загружается JS -->
        </div>
    </div>
</div>
