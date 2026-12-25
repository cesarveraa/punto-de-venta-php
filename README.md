# Punto de venta

Sistema web para la caja, el almacén y la administración de una tienda con varias sucursales. Está hecho con PHP y PostgreSQL, sin frameworks.

![Pantalla de caja con etiquetas de precio y la venta en curso](docs/vender.png)

## Qué hace

| Puesto | Puede |
| --- | --- |
| Caja | Vender en efectivo, tarjeta o QR, calcular el cambio, imprimir el ticket y consultar el stock |
| Almacén | Contar el inventario, poner mínimos y pedir productos a los proveedores |
| Administración | Todo lo anterior, anular ventas, cambiar precios, agregar personal y ver el resumen de 14 días |

Cada persona trabaja con el inventario y las ventas de su sucursal.

![Resumen con las ventas por día](docs/resumen.png)

## Cómo probarlo

Con [Docker](https://docs.docker.com/get-docker/):

```bash
git clone https://github.com/cesarveraa/punto-de-venta-php.git
cd punto-de-venta-php
docker compose up --build
```

Se abre en [localhost:8080](http://localhost:8080). Para usar otro puerto: `PUERTO=8090 docker compose up --build`.

| Usuario | Clave |
| --- | --- |
| `admin` | `admin1234` |
| `caja` | `caja1234` |
| `almacen` | `almacen1234` |

Los productos, las personas y las ventas son inventados.

## Cómo está hecho

- La base de datos mueve el stock con disparadores: una venta lo descuenta, una anulación lo devuelve y un pedido recibido lo suma. Están en [`bd/esquema.sql`](bd/esquema.sql).
- Una venta se guarda completa o no se guarda. Si dos cajas venden el último producto a la vez, solo una lo consigue.
- Los precios se leen de la base de datos, no de lo que manda el navegador.
- Las claves se guardan con bcrypt, y cada formulario lleva un sello contra envíos desde otras páginas.

| Carpeta | Qué hay |
| --- | --- |
| [`publico`](publico) | Lo único que sirve Apache: la entrada, los estilos y el JavaScript de la caja |
| [`src`](src) | Conexión, ventas, inventario, pedidos y personal |
| [`vistas`](vistas) | Las pantallas |
| [`bd`](bd) | Esquema y datos de ejemplo |

La primera versión fue un proyecto universitario de 2024. En 2026 se agregaron la interfaz de góndola, las claves cifradas, las anulaciones, los mínimos, Docker y las pruebas.

## Pruebas

Cambian datos, así que conviene correrlas en la base de ejemplo:

```bash
docker compose up -d --build --wait
docker compose exec -e WEB=http://localhost web php /tienda/pruebas/probar.php
```

## Límites

- No emite facturas electrónicas ni se conecta con el banco: los pagos con tarjeta o QR solo se registran.
- No limita los intentos de entrada. Si se abre a internet, hace falta HTTPS y ese límite en el servidor.
- `bd/ejemplo.sql` trae claves públicas. Para usarlo de verdad hay que quitarlo de `docker-compose.yml` y crear la primera cuenta en la base de datos.

## Equipo

La versión de 2024 la hicimos Cesar Vera, [NandaSampler](https://github.com/NandaSampler), Ignacio Garcia, Jhessika Zarate y Jhulianna Tarqui. La versión de 2026 es de Cesar Vera.

Letra: [Sofia Sans](https://fonts.google.com/specimen/Sofia+Sans), con licencia OFL.

## Contacto

Cesar Vera: [LinkedIn](https://www.linkedin.com/in/cesar-mateo-vera) o [cesar.vera.andrade@gmail.com](mailto:cesar.vera.andrade@gmail.com).
