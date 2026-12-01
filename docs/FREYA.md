# Freya, la asistente de LovePoints

Freya es una asistente visual (un robot con burbujas de diálogo) que vive solo en el
Front-End. **No cambia nada del Back-End**: ni endpoints, ni campos JSON, ni valores
como `resta` / `suma`. Solo decide *cómo se muestran* los mensajes al usuario.

Dibujo propio en SVG (`assets/img/freya-cara.svg` y `freya.svg`): cabeza de robot lavanda,
ojos con pestañas y antena con un corazón rosa. El nombre viene de la diosa nórdica Freya.

## Qué hace

- Todo mensaje al usuario sale por Freya: errores de validación, errores del servidor
  y confirmaciones (por ejemplo, «¡Evento guardado!»).
- Los errores del BE (campo `error` de la respuesta) se muestran tal cual.

## Cuándo habla

- **En formularios** (login, registro, vincular, evento, recarga, predefinido y admin):
  habla sola al enfocar un campo y explica cómo rellenarlo. El texto sale del atributo
  `data-ayuda` del campo, por ejemplo:
  `data-ayuda="Mínimo 4 caracteres y al menos 1 mayúscula."`
- **Al enviar un formulario con un error**: dice qué falta y el campo se marca también
  visualmente (borde rojo y «!»), no solo con el mensaje.
- **En la app y en el admin**: al pulsar el botón «?» explica la página. Si se vuelve a
  pulsar mientras dice esa ayuda, se calla.

## Dónde se ve

- Abajo a la izquierda, igual en móvil y en escritorio.
- La burbuja aparece a su derecha cuando tiene algo que decir.

## Cómo se usa desde el código

```js
state.decirFreya('¡Evento guardado!');           // se muestra y se guarda en la lista
state.decirFreya('Ayuda del campo…', false);      // se muestra, pero no se guarda (ayudas)
state.decirFreyaLuego('¡Cuenta creada!');         // la dirá en la página siguiente
```

## Datos y almacenamiento

- Las páginas son independientes, así que el estado en memoria se pierde al cambiar de página.
  Por eso los últimos 5 mensajes (`state.mensajesFreya`) y el mensaje para la página
  siguiente se guardan en **sessionStorage**: sobreviven a redirecciones y recargas y se
  borran al cerrar la pestaña.
- Nunca se guardan eventos ni importes.
- Toda lectura y escritura va en `try/catch`: la app funciona igual si el almacenamiento
  falla (por ejemplo, en una ventana privada).

## Fuera de alcance

Quedó fuera por tiempo: mover u ocultar a Freya y la animación de «asomarse» al pasar el ratón.
