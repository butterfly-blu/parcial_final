# Documentación de endpoints – LogiTrans Express

Sistema Web de Control de Rutas y Transporte de Carga. Todos los microservicios exponen una API REST que recibe y responde **JSON**.

## Información general

| Microservicio | URL base | Base de datos |
|---|---|---|
| ms-auth | `http://127.0.0.1:8081` | `ms_auth` |
| ms-conductores | `http://127.0.0.1:8082` | `ms_conductores` |
| ms-vehiculos | `http://127.0.0.1:8083` | `ms_vehiculos` |
| ms-rutas | `http://127.0.0.1:8084` | `ms_rutas` |
| ms-viajes | `http://127.0.0.1:8085` | `ms_viajes` |

### Autenticación

Todos los endpoints, excepto `POST /auth/login` y `GET /`, requieren el token que devuelve el login en esta cabecera:

```
Authorization: Bearer <token>
```

Cada microservicio valida el token contra la tabla `usuarios` de `ms_auth`. Revisa que el token exista, que la sesión esté activa (`sesion_activa = 1`) y que el usuario esté `activo`.

### Formato de errores

Todos los errores responden con el mismo formato:

```json
{ "message": "Descripción del error" }
```

| Código | Significado |
|---|---|
| 200 | Consulta o actualización exitosa |
| 201 | Registro creado |
| 400 | Datos inválidos o regla de negocio no cumplida |
| 401 | Token no enviado, inválido o sesión cerrada |
| 403 | Usuario inactivo |
| 404 | Registro no encontrado |
| 409 | Registro duplicado o recurso ocupado |
| 500 | Error interno del servidor |

---

## 1. ms-auth (puerto 8081)

### POST `/auth/login`
Inicia sesión con el **usuario o el correo**. Genera un token nuevo y activa la sesión.

**Body**
```json
{ "login": "admin", "contrasena": "admin123" }
```

**Respuesta 200**
```json
{
  "message": "Inicio de sesión exitoso",
  "token": "9f2c1d...e4",
  "usuario": {
    "id": 1,
    "nombre": "Administrador General",
    "correo": "admin@logitrans.com",
    "usuario": "admin",
    "rol": "administrador",
    "sesion_activa": 1,
    "estado": "activo"
  }
}
```

**Errores:** 400 (faltan datos), 401 `"Usuario o contraseña incorrectos"`, 403 `"El usuario se encuentra inactivo"`.

### POST `/auth/logout` (requiere token)
Invalida el token y cierra la sesión.

**Respuesta 200**
```json
{ "message": "Sesión cerrada correctamente" }
```

### GET `/auth/validar` (requiere token)
Verifica que la sesión siga activa y devuelve el usuario.

**Respuesta 200**
```json
{ "message": "Sesión activa", "usuario": { "id": 1, "nombre": "Administrador General", "rol": "administrador" } }
```

---

## 2. ms-conductores (puerto 8082)

Estados permitidos: `disponible`, `en_ruta`, `inactivo`.

### GET `/conductores`
Lista los conductores. Acepta estos filtros opcionales (query string):

| Parámetro | Ejemplo | Descripción |
|---|---|---|
| `documento` | `?documento=1000` | Coincidencia parcial |
| `licencia` | `?licencia=LIC-10` | Coincidencia parcial del número de licencia |
| `estado` | `?estado=disponible` | Estado exacto |

**Respuesta 200**
```json
[
  {
    "id": 1,
    "nombres": "Carlos",
    "apellidos": "Ramirez",
    "documento": "1000123456",
    "telefono": "3001234567",
    "correo": "carlos@logitrans.com",
    "numero_licencia": "LIC-1001",
    "categoria_licencia": "C2",
    "fecha_vencimiento_licencia": "2027-05-10",
    "estado": "disponible"
  }
]
```

### GET `/conductores/{id}`
Devuelve un conductor. **Errores:** 404 `"Conductor no encontrado"`.

### POST `/conductores`
Registra un conductor. Si no se envía `estado`, queda `disponible`.

**Body**
```json
{
  "nombres": "Laura",
  "apellidos": "Gomez",
  "documento": "1000555666",
  "telefono": "3105556677",
  "correo": "laura@logitrans.com",
  "numero_licencia": "LIC-1003",
  "categoria_licencia": "C2",
  "fecha_vencimiento_licencia": "2028-03-20"
}
```

**Respuesta 201**
```json
{ "message": "Conductor registrado correctamente", "data": { "id": 3, "...": "..." } }
```

**Validaciones**
- Todos los campos son obligatorios (400).
- El correo debe tener un formato válido (400).
- La fecha de vencimiento debe estar en formato `AAAA-MM-DD` y ser **posterior a hoy**, es decir, la licencia no puede estar vencida (400).
- El estado debe ser uno de los permitidos (400).
- No se repiten `documento`, `numero_licencia` ni `correo` (409).

### PUT `/conductores/{id}`
Edita un conductor. Se pueden enviar solo los campos que cambian; aplica las mismas validaciones del registro.

**Body (ejemplo)**
```json
{ "telefono": "3209998877" }
```

**Respuesta 200:** `"Conductor actualizado correctamente"`. **Errores:** 400, 404, 409.

### PATCH `/conductores/{id}/estado`
Cambia el estado del conductor.

**Body**
```json
{ "estado": "inactivo" }
```

**Respuesta 200:** `"Estado del conductor actualizado a inactivo"`. **Errores:** 400 (estado inválido), 404.

---

## 3. ms-vehiculos (puerto 8083)

Estados permitidos: `disponible`, `en_ruta`, `mantenimiento`, `inactivo`.

### GET `/vehiculos`
Filtros opcionales: `placa` (parcial), `tipo` (parcial, sobre `tipo_vehiculo`) y `estado`.

**Respuesta 200**
```json
[
  {
    "id": 1,
    "placa": "ABC123",
    "tipo_vehiculo": "Camion",
    "capacidad_carga": "5000.00",
    "modelo": "2022",
    "marca": "Chevrolet",
    "estado": "disponible"
  }
]
```

### GET `/vehiculos/{id}`
Devuelve un vehículo. **Errores:** 404 `"Vehículo no encontrado"`.

### POST `/vehiculos`
**Body**
```json
{ "placa": "DEF456", "tipo_vehiculo": "Furgon", "capacidad_carga": 3500, "modelo": "2023", "marca": "Hino" }
```

**Respuesta 201:** `"Vehículo registrado correctamente"`.

**Validaciones**
- `placa`, `tipo_vehiculo`, `capacidad_carga`, `modelo` y `marca` son obligatorios (400).
- `capacidad_carga` debe ser un número **mayor a 0** (400).
- La placa se guarda en mayúsculas y **no se puede repetir** (409).

### PUT `/vehiculos/{id}`
Edita un vehículo; permite enviar solo los campos que cambian. **Respuesta 200:** `"Vehículo actualizado correctamente"`. **Errores:** 400, 404, 409.

### PATCH `/vehiculos/{id}/estado`
**Body**
```json
{ "estado": "mantenimiento" }
```
**Respuesta 200:** `"Estado del vehículo actualizado a mantenimiento"`. **Errores:** 400, 404.

---

## 4. ms-rutas (puerto 8084)

### Rutas

#### GET `/rutas`
Filtros opcionales: `origen` y `destino` (parciales).

**Respuesta 200**
```json
[
  {
    "id": 1,
    "ciudad_origen": "Bogota",
    "ciudad_destino": "Medellin",
    "distancia": "420.00",
    "tiempo_estimado": "8 horas",
    "observaciones": "Ruta principal nacional"
  }
]
```

#### GET `/rutas/{id}`
**Errores:** 404 `"Ruta no encontrada"`.

#### POST `/rutas`
**Body**
```json
{ "ciudad_origen": "Bogota", "ciudad_destino": "Cali", "distancia": 460, "tiempo_estimado": "9 horas", "observaciones": "Vía La Línea" }
```

**Respuesta 201:** `"Ruta registrada correctamente"`.

**Validaciones**
- Origen, destino, distancia y tiempo estimado son obligatorios; `observaciones` es opcional (400).
- El origen y el destino no pueden ser la misma ciudad (400).
- La distancia debe ser **mayor a 0** (400).
- No puede existir otra ruta con el mismo origen y destino (409).

#### PUT `/rutas/{id}`
Edita una ruta con las mismas validaciones. **Respuesta 200:** `"Ruta actualizada correctamente"`.

### Programación de viajes

Estados: `programado`, `en_transito`, `retrasado`, `finalizado`, `cancelado`.

Para validar, ms-rutas **lee** (no modifica) las bases `ms_conductores` y `ms_vehiculos`.

#### GET `/programaciones`
Filtros opcionales: `estado`, `fecha` (fecha de salida), `conductor_id` y `vehiculo_id`. Cada registro incluye los datos de la ruta, el conductor y el vehículo.

**Respuesta 200**
```json
[
  {
    "id": 1,
    "conductor_id": 1,
    "vehiculo_id": 1,
    "ruta_id": 1,
    "fecha_salida": "2026-12-20",
    "hora_salida": "06:00:00",
    "fecha_estimada_llegada": "2026-12-20",
    "observaciones": "Carga de alimentos",
    "estado": "programado",
    "ruta": { "id": 1, "ciudad_origen": "Bogota", "ciudad_destino": "Medellin" },
    "conductor": { "id": 1, "nombres": "Carlos", "apellidos": "Ramirez", "estado": "disponible" },
    "vehiculo": { "id": 1, "placa": "ABC123", "estado": "disponible" }
  }
]
```

#### GET `/programaciones/{id}`
**Errores:** 404 `"Programación no encontrada"`.

#### POST `/programaciones`
Programa un viaje. Siempre queda en estado `programado`.

**Body**
```json
{
  "conductor_id": 1,
  "vehiculo_id": 2,
  "ruta_id": 2,
  "fecha_salida": "2026-12-20",
  "hora_salida": "07:30",
  "fecha_estimada_llegada": "2026-12-20",
  "observaciones": "Carga de prueba"
}
```

**Respuesta 201:** `"Viaje programado correctamente"`.

**Validaciones**
- Todos los campos son obligatorios excepto `observaciones` (400).
- Fechas en formato `AAAA-MM-DD` y hora en `HH:MM` (400).
- La fecha de salida no puede ser anterior a hoy, y la de llegada no puede ser anterior a la de salida (400).
- La ruta, el conductor y el vehículo deben existir (400).
- El conductor **no puede estar inactivo**, y su licencia debe estar vigente hasta la fecha de llegada (400).
- El vehículo **no puede estar en mantenimiento ni inactivo** (400).
- El conductor y el vehículo no pueden tener otro viaje `programado`, `en_transito` o `retrasado` en fechas que se crucen (409).

#### PUT `/programaciones/{id}`
Edita la programación, con las mismas validaciones. Solo se permite si está en estado `programado` (400). **Respuesta 200:** `"Programación actualizada correctamente"`.

#### PATCH `/programaciones/{id}/cancelar`
Cancela el viaje. Solo se permite si está en estado `programado` (400). **Respuesta 200:** `"Viaje cancelado correctamente"`.

---

## 5. ms-viajes (puerto 8085)

Registra el seguimiento de cada viaje en la tabla `seguimientos_viajes`. Para mantener la información consistente, actualiza el estado de la programación (`ms_rutas`), del conductor (`ms_conductores`) y del vehículo (`ms_vehiculos`).

El `{id}` de estas rutas es el id de la **programación del viaje**.

#### GET `/viajes/{id}/seguimientos`
Historial del viaje en orden cronológico.

**Respuesta 200**
```json
[
  { "id": 3, "programacion_viaje_id": 1, "fecha": "2026-12-05", "hora": "08:00:12", "estado": "en_transito", "novedad": "Sale de la bodega principal" },
  { "id": 4, "programacion_viaje_id": 1, "fecha": "2026-12-05", "hora": "10:15:40", "estado": "retrasado", "novedad": "Cierre vial en La Línea" }
]
```

**Errores:** 404 `"Viaje no encontrado"`.

#### POST `/viajes/{id}/iniciar`
Inicia el viaje: la programación pasa a `en_transito` y el conductor y el vehículo quedan `en_ruta`.

**Body (opcional)**
```json
{ "novedad": "Sale de la bodega principal" }
```

**Respuesta 200:** `"Viaje iniciado correctamente"`.

**Validaciones**
- No se puede iniciar un viaje **cancelado** (400).
- Solo se pueden iniciar viajes en estado `programado` (400).
- El conductor no puede estar inactivo ni el vehículo en mantenimiento o inactivo (400).
- Ni el conductor ni el vehículo pueden estar ya en ruta en otro viaje (409).

#### POST `/viajes/{id}/novedad`
Registra una novedad y, opcionalmente, cambia el estado entre `en_transito` y `retrasado`.

**Body**
```json
{ "estado": "retrasado", "novedad": "Cierre vial en La Línea" }
```

**Respuesta 201:** `"Novedad registrada correctamente"`.

**Validaciones:** el viaje debe estar en curso (`en_transito` o `retrasado`), la novedad es obligatoria y el estado solo puede ser `en_transito` o `retrasado` (400).

#### POST `/viajes/{id}/finalizar`
Finaliza el viaje: la programación pasa a `finalizado` y el conductor y el vehículo vuelven a `disponible`.

**Body (opcional)**
```json
{ "novedad": "Carga entregada" }
```

**Respuesta 200:** `"Viaje finalizado correctamente"`.

**Validaciones:** no se puede finalizar un viaje que **no ha iniciado**, ni uno cancelado o ya finalizado (400).

---

## Flujo completo de prueba (curl)

```bash
# 1. Login y guardar el token
TOKEN=$(curl -s -X POST http://127.0.0.1:8081/auth/login -H "Content-Type: application/json" -d '{"login":"admin","contrasena":"admin123"}' | php -r 'echo json_decode(stream_get_contents(STDIN), true)["token"];')

# 2. Programar un viaje
curl -X POST http://127.0.0.1:8084/programaciones -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -d '{"conductor_id":1,"vehiculo_id":2,"ruta_id":2,"fecha_salida":"2026-12-20","hora_salida":"07:30","fecha_estimada_llegada":"2026-12-20"}'

# 3. Iniciar, registrar novedad y finalizar (reemplazar 3 por el id devuelto)
curl -X POST http://127.0.0.1:8085/viajes/3/iniciar -H "Authorization: Bearer $TOKEN"
curl -X POST http://127.0.0.1:8085/viajes/3/novedad -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" -d '{"estado":"retrasado","novedad":"Tráfico pesado"}'
curl -X POST http://127.0.0.1:8085/viajes/3/finalizar -H "Authorization: Bearer $TOKEN"

# 4. Historial
curl http://127.0.0.1:8085/viajes/3/seguimientos -H "Authorization: Bearer $TOKEN"

# 5. Cerrar sesión
curl -X POST http://127.0.0.1:8081/auth/logout -H "Authorization: Bearer $TOKEN"
```
