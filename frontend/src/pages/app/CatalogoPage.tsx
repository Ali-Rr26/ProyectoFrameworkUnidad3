import { useState } from 'react';
import { PageHeader } from '../../components/layout/PageHeader';
import {
  Badge,
  Button,
  Checkbox,
  ConfirmModal,
  FormModal,
  Input,
  Pagination,
  QueryState,
  Select,
  Table,
  Textarea,
} from '../../components/ui';
import { QUERY_KEYS } from '../../constants/query-keys.constants';
import { ImagenProducto } from '../../features/catalogo/components/ImagenProducto';
import { useCategorias, useProductos } from '../../features/catalogo/hooks/useCatalogo';
import {
  categoriaSchema,
  numeroONulo,
  productoSchema,
} from '../../features/catalogo/schemas/catalogo.schema';
import type { CategoriaForm, ProductoForm } from '../../features/catalogo/schemas/catalogo.schema';
import type { Categoria, Producto } from '../../features/catalogo/types';
import { useFormularioModal } from '../../hooks/useFormularioModal';
import { useMutacion } from '../../hooks/useMutacion';
import {
  eliminarCategoria,
  eliminarProducto,
  guardarCategoria,
  guardarProducto,
} from '../../services/catalogo.service';
import { formatearMoneda } from '../../utils/formato';

const CATEGORIA_VACIA: CategoriaForm = { nombre: '', orden: 0, activa: true };
const PRODUCTO_VACIO: ProductoForm = {
  categoria: '',
  nombre: '',
  descripcion: '',
  precio: 0,
  stock: null,
  disponible: true,
};
const invalidar = [QUERY_KEYS.catalogo];

function Categorias() {
  const consulta = useCategorias();
  const modal = useFormularioModal<CategoriaForm, Categoria>(categoriaSchema, CATEGORIA_VACIA);
  const [borrando, setBorrando] = useState<Categoria | null>(null);
  const { register, handleSubmit, formState } = modal.form;
  const guardar = useMutacion((d: CategoriaForm) => guardarCategoria(d, modal.editando?.uuid), {
    invalidar,
    exito: 'Categoría guardada.',
    alTerminar: modal.cerrar,
  });
  const eliminar = useMutacion((c: Categoria) => eliminarCategoria(c.uuid), {
    invalidar,
    exito: 'Categoría eliminada.',
    alTerminar: () => setBorrando(null),
  });

  return (
    <section aria-labelledby="t-categorias" className="flex flex-col gap-3">
      <div className="flex items-center justify-between gap-2">
        <h2 id="t-categorias" className="text-lg font-semibold">
          Categorías
        </h2>
        <Button size="sm" onClick={() => modal.abrir(null)}>
          Nueva categoría
        </Button>
      </div>
      <QueryState consulta={consulta} vacio={(p) => p.data.length === 0}>
        {(p) => (
          <Table
            titulo="Categorías"
            filas={p.data}
            claveFila={(c) => c.uuid}
            columnas={[
              { clave: 'nombre', encabezado: 'Nombre', celda: (c) => c.nombre },
              { clave: 'orden', encabezado: 'Orden', celda: (c) => c.orden, numerica: true },
              {
                clave: 'activa',
                encabezado: 'Estado',
                celda: (c) => (
                  <Badge tono={c.activa ? 'success' : 'neutral'}>
                    {c.activa ? 'Activa' : 'Inactiva'}
                  </Badge>
                ),
              },
              {
                clave: 'acciones',
                encabezado: 'Acciones',
                celda: (c) => (
                  <div className="flex flex-wrap gap-2">
                    <Button
                      size="sm"
                      variant="secondary"
                      onClick={() =>
                        modal.abrir(c, { nombre: c.nombre, orden: c.orden, activa: c.activa })
                      }
                    >
                      Editar
                    </Button>
                    <Button size="sm" variant="danger" onClick={() => setBorrando(c)}>
                      Eliminar
                    </Button>
                  </div>
                ),
              },
            ]}
          />
        )}
      </QueryState>
      <FormModal
        abierto={modal.abierto}
        titulo={modal.editando ? 'Editar categoría' : 'Nueva categoría'}
        onCerrar={modal.cerrar}
        onSubmit={handleSubmit((d) => guardar.mutate(d, { onError: modal.fallo }))}
        errorGeneral={modal.errorGeneral}
        valido={formState.isValid}
        enviando={guardar.isPending}
      >
        <Input label="Nombre" error={formState.errors.nombre?.message} {...register('nombre')} />
        <Input
          label="Orden"
          type="number"
          min={0}
          error={formState.errors.orden?.message}
          {...register('orden', { valueAsNumber: true })}
        />
        <Checkbox label="Activa" {...register('activa')} />
      </FormModal>
      <ConfirmModal
        abierto={borrando !== null}
        titulo="Eliminar categoría"
        peligro
        textoConfirmar="Eliminar"
        cargando={eliminar.isPending}
        onConfirmar={() => borrando && eliminar.mutate(borrando)}
        onCerrar={() => setBorrando(null)}
      >
        <p>¿Eliminar «{borrando?.nombre}»?</p>
      </ConfirmModal>
    </section>
  );
}

function Productos() {
  const [pagina, setPagina] = useState(1);
  const [buscar, setBuscar] = useState('');
  const consulta = useProductos({ page: pagina, buscar: buscar || undefined });
  const categorias = useCategorias();
  const modal = useFormularioModal<ProductoForm, Producto>(productoSchema, PRODUCTO_VACIO);
  const [borrando, setBorrando] = useState<Producto | null>(null);
  const [imagen, setImagen] = useState<Producto | null>(null);
  const { register, handleSubmit, formState } = modal.form;
  const guardar = useMutacion(
    (d: ProductoForm) =>
      guardarProducto({ ...d, descripcion: d.descripcion || null }, modal.editando?.uuid),
    {
      invalidar,
      exito: 'Producto guardado.',
      alTerminar: modal.cerrar,
    },
  );
  const eliminar = useMutacion((p: Producto) => eliminarProducto(p.uuid), {
    invalidar,
    exito: 'Producto eliminado.',
    alTerminar: () => setBorrando(null),
  });

  return (
    <section aria-labelledby="t-productos" className="flex flex-col gap-3">
      <div className="flex flex-wrap items-end justify-between gap-2">
        <h2 id="t-productos" className="text-lg font-semibold">
          Productos
        </h2>
        <Button size="sm" onClick={() => modal.abrir(null)}>
          Nuevo producto
        </Button>
      </div>
      <div className="md:max-w-sm">
        <Input
          label="Buscar producto"
          type="search"
          value={buscar}
          onChange={(e) => (setBuscar(e.target.value), setPagina(1))}
        />
      </div>
      <QueryState consulta={consulta} vacio={(p) => p.data.length === 0}>
        {(p) => (
          <>
            <Table
              titulo="Productos"
              filas={p.data}
              claveFila={(f) => f.uuid}
              columnas={[
                { clave: 'nombre', encabezado: 'Nombre', celda: (f) => f.nombre },
                { clave: 'categoria', encabezado: 'Categoría', celda: (f) => f.categoria?.nombre },
                {
                  clave: 'precio',
                  encabezado: 'Precio',
                  celda: (f) => formatearMoneda(f.precio),
                  numerica: true,
                },
                {
                  clave: 'stock',
                  encabezado: 'Stock',
                  celda: (f) => f.stock ?? '—',
                  numerica: true,
                },
                {
                  clave: 'acciones',
                  encabezado: 'Acciones',
                  celda: (f) => (
                    <div className="flex flex-wrap gap-2">
                      <Button
                        size="sm"
                        variant="secondary"
                        onClick={() =>
                          modal.abrir(f, {
                            categoria: f.categoria?.uuid ?? '',
                            nombre: f.nombre,
                            descripcion: f.descripcion ?? '',
                            precio: Number(f.precio),
                            stock: f.stock,
                            disponible: f.disponible,
                          })
                        }
                      >
                        Editar
                      </Button>
                      <Button size="sm" variant="secondary" onClick={() => setImagen(f)}>
                        Imagen
                      </Button>
                      <Button size="sm" variant="danger" onClick={() => setBorrando(f)}>
                        Eliminar
                      </Button>
                    </div>
                  ),
                },
              ]}
            />
            <Pagination
              pagina={p.meta.current_page}
              ultima={p.meta.last_page}
              onCambiar={setPagina}
            />
          </>
        )}
      </QueryState>
      <FormModal
        abierto={modal.abierto}
        titulo={modal.editando ? 'Editar producto' : 'Nuevo producto'}
        onCerrar={modal.cerrar}
        onSubmit={handleSubmit((d) => guardar.mutate(d, { onError: modal.fallo }))}
        errorGeneral={modal.errorGeneral}
        valido={formState.isValid}
        enviando={guardar.isPending}
      >
        <Select
          label="Categoría"
          placeholder="Elija una categoría"
          opciones={(categorias.data?.data ?? []).map((c) => ({
            valor: c.uuid,
            etiqueta: c.nombre,
          }))}
          error={formState.errors.categoria?.message}
          {...register('categoria')}
        />
        <Input label="Nombre" error={formState.errors.nombre?.message} {...register('nombre')} />
        <Textarea
          label="Descripción (opcional)"
          maxLength={500}
          error={formState.errors.descripcion?.message}
          {...register('descripcion')}
        />
        <div className="grid gap-4 md:grid-cols-2">
          <Input
            label="Precio"
            type="number"
            step="0.01"
            min={0}
            error={formState.errors.precio?.message}
            {...register('precio', { valueAsNumber: true })}
          />
          <Input
            label="Stock (vacío = sin control)"
            type="number"
            min={0}
            error={formState.errors.stock?.message}
            {...register('stock', { setValueAs: numeroONulo })}
          />
        </div>
        <Checkbox label="Disponible" {...register('disponible')} />
      </FormModal>
      <ConfirmModal
        abierto={borrando !== null}
        titulo="Eliminar producto"
        peligro
        textoConfirmar="Eliminar"
        cargando={eliminar.isPending}
        onConfirmar={() => borrando && eliminar.mutate(borrando)}
        onCerrar={() => setBorrando(null)}
      >
        <p>¿Eliminar «{borrando?.nombre}»?</p>
      </ConfirmModal>
      <ImagenProducto
        key={imagen?.uuid ?? 'ninguna'}
        producto={imagen}
        onCerrar={() => setImagen(null)}
      />
    </section>
  );
}

export default function CatalogoPage() {
  return (
    <>
      <PageHeader titulo="Catálogo" />
      <div className="flex flex-col gap-10">
        <Categorias />
        <Productos />
      </div>
    </>
  );
}
