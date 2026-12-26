# Punto de venta

Sistema web para una tienda con varias sucursales: la caja, el almacén, las compras y los reportes. Está hecho con PHP y PostgreSQL, sin frameworks.

![Pantalla de venta con los productos y la venta en curso](docs/vender.png)

## Qué hace

| Puesto | Puede |
| --- | --- |
| Caja | Abrir y cerrar su caja, vender en efectivo, tarjeta o QR, recibir devoluciones, anotar el efectivo que entra o sale y buscar ventas y clientes |
| Almacén | Contar el inventario, enviar y recibir productos de otra sucursal, pedir a los proveedores y registrar lo que llega |
| Administración | Todo lo anterior en cualquier sucursal, anular ventas, manejar productos, precios, proveedores, personal y sucursales, y ver los reportes |

Al entrar se elige la sucursal y se abre el menú, con las opciones de cada puesto.

![Menú de opciones de administración](docs/menu.png)

### Caja

Cada persona abre su caja con un monto y la cierra contando billetes y monedas. El sistema no dice cuánto debería haber hasta que termina de contar. Recién ahí muestra si cuadra, si falta o si sobra.

![Cierre de caja contando billetes y monedas](docs/caja.png)

### Inventario

Cada producto tiene su kardex: ventas, devoluciones, compras, traslados y ajustes, con la persona, la hora y el saldo. Lo que se envía a otra sucursal queda en camino hasta que allá confirman que llegó.

![Inventario con los detalles de un producto](docs/inventario.png)

![Kardex de un producto](docs/kardex.png)

### Compras

Al hacer un pedido sugiere cuánto pedir: lo vendido en dos semanas más el mínimo, menos lo que ya hay y lo que está en camino. El pedido puede llegar en partes, y si llega más caro cambia el costo y avisa cuando ya no deja ganancia.

![Pedido a un proveedor con cantidades sugeridas](docs/pedido.png)

### Reportes

Ventas y ganancia por día, hora, producto, categoría, persona, cliente y forma de pago, puntualidad de los proveedores y pérdidas. Todo se descarga para Excel.

![Reportes de dos semanas](docs/reportes.png)

### En el celular

![Menú, productos, cobro e inventario en un celular](docs/celular.png)

## Cómo probarlo

Con [Docker](https://docs.docker.com/get-docker/):

```bash
git clone https://github.com/cesarveraa/punto-de-venta-php.git
cd punto-de-venta-php
docker compose up --build
```

Se abre en [localhost:8080](http://localhost:8080). Para usar otro puerto: `PUERTO=8090 docker compose up --build`.

| Usuario | Clave | Puesto |
| --- | --- | --- |
| `admin` | `admin1234` | Administración |
| `caja` y `tarde` | `caja1234` | Caja en Centro |
| `almacen` | `almacen1234` | Almacén en Centro |
| `caja2` | `caja1234` | Caja en Miraflores |
| `almacen2` | `almacen1234` | Almacén en Miraflores |

Trae un mes de trabajo en dos sucursales, con más de mil ventas, que termina el día antes de encenderlo. Los productos, las personas y los montos son inventados.

### Empezar sin datos

1. En `docker-compose.yml`, quita la línea de `ejemplo.sql`.
2. Crea un archivo `.env` con la clave de la base: `BD_CLAVE=una-clave-larga`.
3. Enciende la tienda y crea la primera cuenta:

```bash
docker compose up -d --build --wait
docker compose exec web php /tienda/servidor/primera-cuenta.php
```

## Cómo está hecho

| Carpeta | Qué hay |
| --- | --- |
| [`publico`](publico) | Lo único que sirve Apache: la entrada, los estilos, el JavaScript y las imágenes |
| [`servidor/controladores`](servidor/controladores) | Las direcciones de cada sección y qué puestos pueden usarlas |
| [`servidor/modelos`](servidor/modelos) | Ventas, caja, inventario, compras, clientes, personal y reportes |
| [`vistas`](vistas) | Las pantallas |
| [`bd`](bd) | Las tablas, las reglas y los datos de ejemplo |

- **Un solo camino para el stock.** Vender, anular, devolver, recibir y trasladar pasan por la misma función de la base de datos, que cambia la cantidad y escribe el movimiento. Un movimiento guardado no se puede cambiar ni borrar. Está en [`bd/reglas.sql`](bd/reglas.sql).
- **Todo o nada.** Una venta se guarda completa o no se guarda. Si dos cajas venden el último producto a la vez, solo una lo consigue.
- **El servidor calcula.** Los precios, los totales y el cambio salen de la base de datos, no de lo que manda el navegador.
- **Cuentas.** Las claves se guardan con bcrypt, cinco intentos fallidos cierran la entrada por diez minutos y la bitácora anota quién cambió precios, cuentas o anuló ventas.

La primera versión fue un proyecto universitario de 2024, con ventas, inventario, pedidos, clientes, personal y sucursales. En 2026 se agregaron los cierres de caja, el kardex, las devoluciones, los traslados, los pedidos en partes, los reportes, la bitácora, los dibujos de los productos, la versión para el celular, Docker y las pruebas. El diseño parte del de 2024.

## Pruebas

Son 54 pruebas del sistema y un recorrido con Chrome que vende, devuelve, cierra la caja, cambia de sucursal, recibe un pedido y traslada productos. Cambian los datos de ejemplo.

```bash
docker compose up -d --build --wait
docker compose exec -e WEB=http://localhost web php /tienda/pruebas/probar.php
npm install --no-save --prefix . playwright-core@1 && node pruebas/navegador.mjs
```

GitHub Actions las corre en cada cambio.

## Límites

- No emite facturas electrónicas ni se conecta con el banco: los pagos con tarjeta o QR solo se registran.
- Los tickets se imprimen desde el navegador. Falta probarlo con una impresora de tickets y con un lector de códigos de barras.
- Para abrirlo a internet hace falta HTTPS.

## Equipo

La versión de 2024 la hicimos Cesar Vera, [NandaSampler](https://github.com/NandaSampler), Ignacio Garcia, Jhessika Zarate y Jhulianna Tarqui. La versión de 2026 es de Cesar Vera.

- Letra: [Sofia Sans](https://fonts.google.com/specimen/Sofia+Sans), con licencia OFL.
- Dibujos de los productos: [Fluent Emoji](https://github.com/microsoft/fluentui-emoji) de Microsoft, con [licencia MIT](publico/dibujos/LICENCIA.txt).
- Foto de la entrada: [Alabama Extension](https://commons.wikimedia.org/wiki/File:Fruit_section_of_a_grocery_store.jpg), de dominio público (CC0).

## Contacto

Cesar Vera: [LinkedIn](https://www.linkedin.com/in/cesar-mateo-vera) o [cesar.vera.andrade@gmail.com](mailto:cesar.vera.andrade@gmail.com).
