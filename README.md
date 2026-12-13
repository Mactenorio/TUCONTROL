# TUCONTROL · Contabilidad personal

El asistente registra los importes en lempiras (HNL). Si detecta otra moneda, pide el importe exacto en lempiras. Antes de guardar pregunta por el concepto de cada movimiento conversacional y presenta el resumen para confirmación. En el formato por líneas puedes escribir directamente el concepto en la última columna.

Aplicación de contabilidad personal en lempiras para que cada integrante del grupo lleve su propio registro. Laravel 13, PHP 8.3+, MySQL, Blade, Bootstrap 5, JavaScript y Chart.js. La interfaz conserva el azul oscuro y blanco de la propuesta original; el archivo HTML de la vista previa no estaba disponible para reutilizarlo.

## Arranque en Windows con Docker Desktop

Abre Docker Desktop y, desde la carpeta **TUCONTROL** en la terminal de PowerShell de VS Code, ejecuta:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\docker-configurar.ps1
docker compose --env-file .env.docker up --build -d --wait
```

El primer comando genera una clave y contraseñas para esta instalación en `.env.docker`. Si el archivo ya existe, lo conserva. El segundo construye la aplicación, inicia MySQL y aplica las migraciones cuando la base está lista. La primera vez puede tardar varios minutos.

Abre [TUCONTROL](http://127.0.0.1:8000). Si el puerto está ocupado, cambia `TUCONTROL_PORT` a `8001` en `.env.docker`, vuelve a ejecutar Compose y abre [el puerto 8001](http://127.0.0.1:8001). Docker guarda los movimientos en un volumen de MySQL propio. Para detener la aplicación y conservar esos datos, usa `docker compose --env-file .env.docker down`.

Para ejecutar las pruebas con SQLite en un contenedor desechable:

```powershell
docker compose --env-file .env.docker run --rm --no-deps -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e CACHE_STORE=array -e SESSION_DRIVER=array -e OPENAI_API_KEY= app composer test
```

El asistente virtual está disponible al iniciar sesión. Docker usa Whisper multilingüe para dictar en español y conserva Vosk como alternativa local cuando Whisper no está disponible. La primera ejecución descarga los modelos. Si hay poca confianza en la transcripción, el texto queda disponible para corregirlo antes de enviar. El dictado se procesa en el equipo. Guarda ese archivo en privado. Las credenciales de MySQL se aplican cuando se crea el volumen. Conserva la configuración privada asociada a ese volumen.

### Ver las tablas con phpMyAdmin

Desde **TUCONTROL**, inicia el panel local:

```powershell
docker compose --env-file .env.docker up -d phpmyadmin
```

Abre [phpMyAdmin de TUCONTROL](http://127.0.0.1:8082). Usa el usuario `tucontrol_app` y, como contraseña, el valor de `TUCONTROL_DB_PASSWORD` de tu archivo local `.env.docker`. En el menú lateral, abre **tucontrol** y selecciona una tabla para ver sus registros. Para apagar solo este panel, ejecuta `docker compose --env-file .env.docker stop phpmyadmin`.

## Instalación directa sin Docker

1. Abre la carpeta **TUCONTROL** (la que contiene `artisan`). Necesitas PHP 8.3 o posterior, Composer 2, Node.js con npm y MySQL 8.0 u 8.4. En PHP habilita `pdo_mysql`, `pdo_sqlite` (para las pruebas), `curl`, `mbstring` y `zip`, además de las extensiones requeridas por Laravel.
2. Inicia MySQL. Desde MySQL Workbench o la consola de MySQL, ejecuta lo siguiente con un usuario que pueda crear bases y usuarios. Reemplaza el texto de ejemplo por una contraseña local propia.

   ```sql
   CREATE DATABASE tucontrol CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'tucontrol_app'@'127.0.0.1' IDENTIFIED BY 'REEMPLAZA_ESTA_CONTRASEÑA';
   GRANT ALL PRIVILEGES ON tucontrol.* TO 'tucontrol_app'@'127.0.0.1';
   ```

3. En la terminal de PowerShell de VS Code, ejecuta:

   ```powershell
   Copy-Item .env.example .env
   composer install
   npm.cmd ci
   npm.cmd run build
   php artisan key:generate
   ```

   Si ya tienes un `.env` local, consérvalo y revisa sus valores. Si PowerShell no reconoce PHP o Composer y usas Laragon, abre **Terminal** desde Laragon y entra a la carpeta del proyecto, o configura VS Code para encontrar los ejecutables de Laragon. Si Composer indica que no puede extraer ZIP, habilita `extension=zip` en el archivo que indica `php --ini`.

4. En `.env`, ajusta los valores `DB_*` a tu servidor y escribe la contraseña en `DB_PASSWORD`. Si contiene espacios o `#`, usa comillas. Después ejecuta:

   ```powershell
   php artisan migrate
   php artisan serve --host=127.0.0.1
   ```

5. Abre [TUCONTROL en tu equipo](http://127.0.0.1:8000). Registra un usuario por integrante. Para habilitar el rol de administrador en un usuario registrado, ejecuta `php artisan tucontrol:admin correo@ejemplo.com`. Este rol tiene una pantalla restringida y no tiene acceso a los movimientos de otros participantes.

No compartas `.env`. Comparte `.env.example`, los archivos fuente y los archivos de dependencias bloqueadas (`composer.lock`, `package-lock.json`). Cada equipo puede recrear `vendor`, `node_modules` y `public/lib` con los comandos anteriores. La interfaz carga Bootstrap y Chart.js desde el propio proyecto.

## Cuentas, tarjetas y análisis

- En **Bancos y efectivo**, crea las cuentas y registra el saldo inicial que tenías antes de empezar a anotar movimientos. Puedes corregir ese saldo en las cuentas existentes.
- En **Tarjetas de crédito**, registra el límite, la deuda inicial y los días de corte y pago. Anota cada compra como gasto de la tarjeta. Usa **Registrar pago** en la tarjeta correspondiente y selecciona el banco o efectivo de donde salió. TUCONTROL registra el abono como transferencia para actualizar la deuda y el saldo de origen sin duplicar el gasto.
- En **Presupuestos**, crea categorías como Universidad o Casa y asigna un límite para el mes elegido. El panel avisa a partir del 80 % y cuando alcanzas el límite. El panel también avisa sobre gastos individuales desde el monto que configures, uso alto de crédito y fechas de pago cercanas.
- En **Análisis y reportes**, filtra por mes y cuenta. Compara ingresos y gastos con el mes anterior, revisa seis meses de tendencia y consulta los gastos por categoría. Descarga los ingresos y gastos filtrados en CSV o usa **Imprimir / PDF** para guardar el resumen.

TUCONTROL calcula con los registros que introduces. Los saldos iniciales y las transferencias cambian los saldos de las cuentas, pero se excluyen de los ingresos y gastos de los reportes. Las alertas se muestran dentro de la aplicación.

## Resumen al iniciar sesión y revisión de pagos

En **Lo más importante hoy** aparecen el presupuesto con mayor uso, la meta mensual de ahorro y una tarjeta que requiere revisión. Para medir el ahorro, marca una cuenta bancaria en **Bancos y efectivo**, fija una meta en **Resumen** y registra aportes o retiros como transferencias. El progreso mide los aportes netos del mes a las cuentas bancarias marcadas como ahorro.

Cuando el pago de tarjeta supera o queda por debajo de la deuda registrada, TUCONTROL muestra los tres importes antes de guardar: deuda, pago y saldo resultante. El pago parcial deja un recordatorio en el panel mientras quede deuda y sea el último pago registrado de esa tarjeta. El saldo de TUCONTROL puede incluir compras posteriores al corte. Usa el estado de cuenta del emisor para verificar el pago de contado, la fecha límite y los intereses aplicables.

## Agenda de gastos fijos

En **Gastos fijos**, indica el nombre, monto previsto, próximo vencimiento, frecuencia y cuántos días antes quieres el aviso. Puedes programar un solo pago o uno cada mes. En el inicio de sesión aparece una ventana con los gastos que ya están dentro del plazo de aviso y los vencidos que sigan pendientes. La misma ventana reúne presupuestos y tarjetas que requieren atención y muestra el recordatorio de ahorro solo en el primer acceso de cada mes.

Cuando atiendas un vencimiento, márcalo en la agenda. Si es mensual, el siguiente se programa para el mismo día del próximo mes, o el último día si el mes es más corto. Registra el pago real en **Movimientos** para que se refleje en el saldo y en los reportes.

## Capturar gastos por factura o voz

Abre **Capturar gastos**. Sube una foto JPG o PNG, o un PDF de hasta 6 MB. TUCONTROL usa Tesseract para leer la primera página del PDF o la foto y propone el total y la fecha cuando los reconoce. El procesamiento ocurre en el contenedor de la aplicación. El archivo se usa de forma temporal y no se guarda con el movimiento. Si ejecutas TUCONTROL sin Docker, instala Tesseract con los idiomas español e inglés y Poppler para PDF, y agrégalos a la ruta de programas del sistema.

En **Dictar un gasto**, permite el micrófono y di, por ejemplo, «Gasté ciento ochenta lempiras en gasolina ayer». Pulsa **Grabar con IA** y luego **Detener y transcribir**. En Docker, TUCONTROL interpreta hasta 20 segundos de audio en el equipo con Whisper o Vosk. TUCONTROL no guarda el audio con el movimiento. También puedes dictar con el navegador, usar **Win + H** en el campo de texto o escribir directamente. Corrige el texto si hace falta y pulsa **Interpretar gasto**. Revisa monto, fecha, cuenta y categoría antes de pulsar **Confirmar y guardar gasto**.

## Tema y recuperación de contraseña

Puedes elegir Claro u Oscuro antes de iniciar sesión. Al entrar, TUCONTROL guarda esa elección en tu cuenta. Dentro del panel, el tema se cambia desde el interruptor de la cabecera. En escritorio, el menú lateral se expande al pasar el cursor o navegar con el teclado. En pantallas pequeñas, ábrelo con el botón de la cabecera.

Si olvidas tu contraseña, abre **¿Olvidaste tu contraseña?** e indica el correo de tu cuenta. En la instalación local con Docker, Mailpit recibe estos correos en [la bandeja de pruebas](http://127.0.0.1:8025). Abre el mensaje más reciente para tu correo y sigue el enlace. El enlace caduca en 60 minutos y se puede usar una sola vez. Mailpit recibe los mensajes localmente.

Si iniciaste solo el servicio de la aplicación, puedes levantar la bandeja con `docker compose --env-file .env.docker up -d mailpit`. Para una instalación con entrega real por correo, configura un servidor SMTP y la URL pública de la aplicación.

## Prueba rápida

1. Registra a Ana. Anota un **ingreso** de **1000** (Salario) y un **gasto** de **180,50** (Transporte), ambos en Efectivo con fecha de hoy. Comprueba el saldo **L 819.50**, la gráfica y los dos registros.
2. Crea una cuenta de banco y cambia al modo oscuro. Cierra sesión y vuelve a entrar: el tema se conserva.
3. Registra a Luis. Su panel empieza en cero y solo muestra sus propias cuentas y movimientos. El menú de administración aparece únicamente en el usuario promovido.
4. Ejecuta `composer test` para verificar registro, sesión, aislamiento, saldo, tema y consultas del asistente. Las pruebas usan SQLite en memoria y simulan las respuestas de OpenAI para el chat y el dictado.

## Asistente financiero

En **Voz del asistente**, elige una voz femenina o masculina en español y pulsa **Escuchar muestra**. La selección se conserva para tu usuario en ese navegador. Docker descarga el modelo de voz Sharvard durante la instalación y Piper genera el audio en el equipo. La conversación usa el modelo local de TUCONTROL. Si expresas dudas sobre el monto, la fecha o el medio de pago, el asistente solicita una aclaración. Si corriges la última propuesta antes de confirmarla, TUCONTROL invalida esa propuesta para que el botón anterior no guarde los datos equivocados.

Docker inicia el modelo de lenguaje Qwen2.5 de 1.5 mil millones de parámetros mediante llama.cpp en un servicio privado del proyecto. Al instalarse descarga aproximadamente 1 GB de pesos y los conserva en un volumen. El modo `local` combina conversación general con consultas de la base y registro guiado. En equipos con una configuración anterior que fije `TUCONTROL_ASSISTANT_MODE=demo`, cambia ese valor a `local` y ejecuta `docker compose --env-file .env.docker up -d --build`.

Prueba «Gasté 300 lps en el barberio». Responde cómo pagaste, identifica la cuenta o tarjeta por nombre y revisa la propuesta. Una transferencia a un comercio cuenta como gasto de la cuenta bancaria indicada. Los traspasos entre cuentas propias se hacen desde Cuentas. Para conversar sobre otro tema mientras completas un registro, di «cancelar» para descartar el borrador.

El chat se abre desde **Resumen → Registrar con asistente**. En **Asistente local** funciona sin clave ni conexión a un proveedor de IA. Las consultas y los movimientos usan la base del usuario que inició sesión. Puedes preguntar «¿Cuánto gasté este mes?», «¿Qué transferencias hice hoy?» o «¿Cuánto tengo en efectivo?». El mes sin año corresponde al año actual.

En **Conversar por voz**, habla después de activar el micrófono. Una pausa de aproximadamente 1,25 segundos después de hablar cierra el turno. El servicio local `voice-preview` mantiene el reconocedor cargado para mostrar transcripciones parciales. Las consultas breves de totales que reconoce directamente pueden responderse sin una segunda transcripción. Cuando el dictado queda dudoso, puedes editarlo o activar el micrófono para repetir. El navegador lee la respuesta y vuelve a escuchar. Pulsa **Finalizar conversación** para salir. Una propuesta de registro requiere confirmación en pantalla. El modo continuo necesita un navegador con grabación de audio, análisis del micrófono y síntesis de voz. En **Opciones de dictado** puedes grabar un mensaje y revisarlo antes de enviarlo.

En el modo local puedes preguntar «¿Cómo voy con mi presupuesto?» o «Muéstrame mis últimos gastos». El modelo recibe un resumen de tu propia cuenta con cifras de este mes y del anterior, presupuestos, saldos y progreso del ahorro. Puedes plantear «Si gasto 250 en Alimentación, ¿cuánto me quedaría?» con un presupuesto mensual de esa categoría. Durante las preguntas de un registro puedes corregir el monto con «perdón, eran 350».

Puedes preguntar «¿Cuánto gasté ayer?», continuar con «¿Y el mes pasado?» y consultar «¿Qué pagos pendientes tengo?». TUCONTROL revisa tu agenda de gastos fijos y la deuda registrada de tus tarjetas. Ante «el mes de ayer», pregunta si quisiste decir ayer o el mes pasado.

### Guion para la presentación

1. Registra un usuario de prueba y abre **Asistente financiero**. Pulsa **Ejemplo de ingreso y gasto**, revisa el texto y envíalo. En la demostración, escribe una línea por registro con el orden `tipo | monto | cuenta | categoría | nota`. Se usa la fecha de hoy.
2. Comprueba el desglose de la propuesta. Pulsa **Confirmar y guardar** para registrar un ingreso de L 1,500.00 y un gasto de L 85.50 en Efectivo. En una cuenta nueva, «¿Cuánto tengo en efectivo?» muestra L 1,414.50. En **Resumen** y **Movimientos** verás los registros y gráficos actualizados.
3. Envía otro lote y cancélalo. Recarga el chat para ver el resultado en el historial. Entra con otra cuenta para comprobar el aislamiento. El historial muestra hasta 30 intercambios recientes y las propuestas vencen a los 15 minutos.

### Conversación y voz

Tras «¿Por qué gasté más?» o «¿Dónde gasto más?», pregunta «¿Cuáles fueron esas compras?». El chat mantiene la categoría y las fechas durante 15 minutos y permite abrir el historial filtrado. El borrador muestra monto, cuenta, fecha y concepto mientras completas un movimiento. En **Probar mi micrófono** hay 15 frases con evaluación de monto, moneda, cuenta y tiempo hasta el primer texto. Los resultados de práctica permanecen en la página hasta recargar.

Al abrir el chat se muestra el turno más reciente y las propuestas activas. El historial anterior se puede desplegar. Durante el dictado local, TUCONTROL procesa avances de audio cada pocos segundos y verifica la frase completa al terminar. El tiempo depende del equipo. Los avances no se envían como mensajes. En navegadores compatibles también se puede elegir el dictado del navegador con resultados parciales. Prueba «¿Por qué gasté más?» para comparar períodos de igual duración o pregunta por el gasto en una categoría mientras completas el concepto de un movimiento.

### Asistente híbrido local

Docker incluye Ollama en la red privada de TUCONTROL. Desde la carpeta del proyecto ejecuta `docker compose --env-file .env.docker up -d --build` y luego `docker compose --env-file .env.docker exec ollama ollama pull qwen2.5:1.5b`. La primera descarga requiere internet y espacio en disco. Después, las recomendaciones se generan en el equipo. Para usar otro modelo, descárgalo en Ollama y define `TUCONTROL_OLLAMA_MODEL` en `.env.docker`. En una instalación directa usa `OLLAMA_URL=http://localhost:11434` y `OLLAMA_MODEL=qwen2.5:1.5b`.

Prueba «Gasté mil varas en pizza», «¿Dónde estoy gastando más?», «¿Cómo puedo ahorrar?» y «¿Cuánto gastaré?». El chat conserva el texto original y solicita aclaración para pesos, retiros y depósitos ambiguos. El sistema de reglas valida los registros. Las consultas se calculan sobre los datos del usuario. Ollama explica hábitos usando el resumen mensual y los tres turnos recientes. Si Ollama está apagado, el chat informa la indisponibilidad. La previsión usa el promedio móvil de los últimos tres meses cerrados con actividad y describe la evolución del gasto. El margen de ahorro proyectado representa ingresos menos gastos; el ahorro real se obtiene de las transferencias a cuentas de ahorro.

### Activar OpenAI

Con TUCONTROL ya funcionando en Docker, abre la terminal de VS Code en la carpeta TUCONTROL y ejecuta `powershell -ExecutionPolicy Bypass -File .\scripts\conectar-openai.ps1`. Introduce tu clave privada en el campo oculto. El asistente de configuración realiza una llamada breve y facturable sin datos financieros para verificar que el modelo admite herramientas. Solo entonces actualiza `.env.docker` y reinicia la aplicación. Usa `-Modelo` para seleccionar otro modelo compatible. La clave queda en el equipo. Conserva `.env.docker` fuera de los archivos de entrega.

En una instalación directa, añade a tu `.env` local:

```dotenv
ASSISTANT_MODE=openai
ASSISTANT_OPENAI_API_KEY=
ASSISTANT_OPENAI_MODEL=
```

Completa la clave y el identificador de un modelo habilitado en tu cuenta que admita llamadas estrictas a funciones en Chat Completions. Ejecuta `php artisan config:clear` y reinicia el servidor. Para Docker, añade `TUCONTROL_ASSISTANT_MODE=openai`, `TUCONTROL_ASSISTANT_OPENAI_API_KEY` y `TUCONTROL_ASSISTANT_OPENAI_MODEL` a `.env.docker` y ejecuta `docker compose --env-file .env.docker up -d --build --wait`. Si aparece un error del proveedor, revisa la configuración o selecciona explícitamente el modo `demo`.

En OpenAI prueba «Registra 1500 lempiras de salario y un gasto de 85,50 lempiras en almuerzo, ambos hoy en Efectivo». El proveedor interpreta el texto y propone una operación estructurada. TUCONTROL valida el lote, calcula las consultas en la base local y guarda hasta diez movimientos en una sola transacción al confirmar. Puedes consultar gastos, ingresos, transferencias y efectivo por los períodos admitidos. Usa los módulos de Movimientos y Cuentas para editar, anular o transferir.

Puedes dictar en el chat o enviar tu transcripción desde Capturar gastos con **Continuar con el asistente**. Prueba «Tuve un gasto de seiscientos lempiras en una gasolinera el día de ayer». El asistente local reconoce Transporte y pregunta por los datos pendientes. Responde con texto o voz. Escribe «cancelar» para abandonar una aclaración local. OpenAI recibe el mensaje, el catálogo personal de cuentas y categorías, las aclaraciones pendientes y hasta seis intercambios recientes de la sesión. Esos intercambios pueden incluir montos. La aplicación calcula el presupuesto disponible por categoría, los últimos cinco movimientos, los saldos y los totales en su propia base de datos. Usa datos de práctica para la presentación. El enlace de voz abre **Capturar gastos**. Su transcripción con OpenAI se activa por separado mediante `OPENAI_API_KEY` o `TUCONTROL_OPENAI_API_KEY` en Docker.

Para una instalación existente, aplica la migración nueva con `php artisan migrate` o recrea el servicio de Docker con el comando de arriba. Conserva tu archivo de entorno y la base existente.


## Qué incluye y qué sigue

En **Movimientos**, abre **Editar** para corregir un ingreso o gasto, o **Detalle e historial** para consultar sus cambios y anularlo. Para recuperarlo, filtra el historial por **Anulados** y abre **Ver y recuperar**. Las correcciones se reflejan en los saldos, presupuestos y reportes. El registro de cambios comienza con la primera corrección.

La conexión automática a bancos y los avisos externos quedan para otra etapa.

Los archivos de interfaz están en `resources/views` y `public`; las reglas de negocio en `app/Http/Controllers` y `app/Services`; el esquema de MySQL en `database/migrations`; y las rutas en `routes`.

Las dos voces españolas proceden del [modelo Sharvard para Piper](https://huggingface.co/rhasspy/piper-voices/blob/main/es/es_ES/sharvard/medium/MODEL_CARD), entrenado con el [corpus Sharvard](https://datashare.ed.ac.uk/handle/10283/574) bajo [CC BY 3.0](https://creativecommons.org/licenses/by/3.0/).

### Chat local con Ollama y cierre de mes

Para usar el modelo del equipo en Docker, ejecuta `docker compose --env-file .env.docker exec ollama ollama pull qwen3:4b`. En `.env.docker` configura `TUCONTROL_ASSISTANT_LOCAL_URL=http://ollama:11434/v1/chat/completions` y `TUCONTROL_ASSISTANT_LOCAL_MODEL=qwen3:4b`. Aplica los cambios con `docker compose --env-file .env.docker up -d --build app`.

Prueba «Dame la proyección financiera de este mes» para estimar el cierre al ritmo de ingresos y gastos del mes. El chat reconoce giros como «se me fue» y «me cayó» y puede consultar los últimos seis intercambios.
