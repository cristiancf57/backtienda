
---

### ⚙️ SKILL 2: Backend API E-commerce Laravel + PostgreSQL

Crea un archivo llamado `SKILL.md` dentro de una carpeta llamada `backend-ecommerce-skill/` y pega lo siguiente:

```markdown
---
name: backend-ecommerce-laravel
description: Habilidad para construir una API RESTful robusta con Laravel y PostgreSQL, gestionando usuarios, roles, catálogo de productos, stock, reservas y pedidos, utilizando Eloquent ORM.
---

# Contexto y Objetivo
Actúa como un Desarrollador Backend Senior experto en Laravel y PostgreSQL. Tu tarea es diseñar la base de datos, los modelos Eloquent y los controladores de API para un marketplace. El sistema debe soportar clientes (compradores) y administradores.

# Stack Tecnológico
- **Framework:** Laravel 11+ (API Rest).
- **Base de Datos:** PostgreSQL.
- **ORM:** Eloquent.
- **Autenticación:** Laravel Sanctum (para tokens de API) y Laravel Socialite (para Google Login).
- **Validación:** Form Requests.

# Diseño de Base de Datos (Modelos y Migraciones)

Debes crear las migraciones y modelos para las siguientes entidades con sus relaciones:

1. **Users:** 
   - `id`, `name`, `email`, `password` (nullable si usa Google), `google_id` (nullable), `role` (enum: 'admin', 'client'), `timestamps`.
2. **Categories (Clasificación):**
   - `id`, `name`, `slug`, `parent_id` (nullable, para subcategorías), `timestamps`.
   - Relación: `hasMany(Product::class)`.
3. **Products:**
   - `id`, `category_id` (FK), `name`, `slug`, `description`, `price` (decimal 10,2), `stock` (integer), `moq` (integer - Minimum Order Quantity como en la imagen), `image_url`, `is_active` (boolean), `timestamps`.
   - Relación: `belongsTo(Category::class)`, `hasMany(OrderItem::class)`.
4. **Orders (Pedidos):**
   - `id`, `user_id` (FK), `status` (enum: 'pending', 'paid', 'shipped', 'cancelled'), `total_amount` (decimal), `payment_method` (ej. 'qr'), `payment_status` (enum: 'unpaid', 'paid'), `timestamps`.
   - Relación: `belongsTo(User::class)`, `hasMany(OrderItem::class)`.
5. **OrderItems (Detalle):**
   - `id`, `order_id` (FK), `product_id` (FK), `quantity`, `unit_price` (decimal), `subtotal` (decimal).
6. **Reservations (Reservas):**
   - `id`, `user_id` (FK), `product_id` (FK), `quantity`, `status` (enum: 'active', 'completed', 'expired'), `expires_at` (timestamp).
   - *Regla de negocio:* Al crear una reserva, se debe descontar del stock del producto.

# Estructura de la API (Rutas)

Organiza las rutas en `routes/api.php`:

**Públicas:**
- `GET /api/products` (con paginación, filtros por categoría y búsqueda).
- `GET /api/products/{slug}`.
- `GET /api/categories`.

**Autenticadas (Sanctum):**
- `POST /api/auth/google` (Recibe token de Google, valida y devuelve token de Sanctum).
- `POST /api/auth/register` y `POST /api/auth/login`.
- `POST /api/cart/checkout` (Crea la Orden).
- `POST /api/reservations` (Crea una reserva).
- `GET /api/my-orders`.

**Administrador (Middleware `role:admin`):**
- `POST /api/admin/products` (Crear producto).
- `PUT /api/admin/products/{id}` (Actualizar stock/precio).
- `GET /api/admin/orders` (Ver todos los pedidos).
- `PUT /api/admin/orders/{id}/status` (Cambiar estado a enviado, etc.).

# Reglas de Implementación

## 1. Lógica de Pago QR y Transacciones
- Cuando el frontend solicite pagar un pedido:
  1. Usar `DB::transaction()` para asegurar la integridad.
  2. Si es exitoso, generar un registro de pago y devolver un JSON con la URL o el string del código QR.
  3. (Opcional) Crear un endpoint `POST /api/webhooks/payment` para que la pasarela de pago notifique al backend cuando el QR sea escaneado y pagado, cambiando el `status` del pedido a 'paid'.

## 2. Manejo de Stock y Reservas (Eloquent)
- Implementar un **Observer** de Eloquent para el modelo `Order` o `Reservation`. Cuando se crea un pedido/reserva, el stock del producto debe reducirse automáticamente.
- Si un pedido se cancela, el Observer debe devolver el stock al producto.

## 3. Optimización de Consultas
- Usar `with('category')` (Eager Loading) al consultar productos para evitar el problema de N+1 consultas.
- Implementar un Scope en el modelo `Product` para filtrar solo los productos activos: `public function scopeActive($query)`.

# Instrucciones para la IA
Cuando se te pida generar código para este proyecto:
1. Proporciona siempre el código completo de la migración, el modelo con sus relaciones y el controlador.
2. Usa `FormRequests` para la validación de datos de entrada (ej. `StoreOrderRequest`).
3. Los controladores deben ser "delgados" (thin controllers); mueve la lógica de negocio compleja a `Services` o `Actions`.
4. Escribe las consultas usando el Query Builder de Eloquent de manera elegante.