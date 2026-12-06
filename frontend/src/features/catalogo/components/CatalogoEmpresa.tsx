import { useState } from 'react';
import { Button, Input, Pagination, QueryState } from '../../../components/ui';
import { MESSAGES } from '../../../constants/messages.constants';
import { useCarrito } from '../../../hooks/useCarrito';
import { useToast } from '../../../hooks/useToast';
import { cn } from '../../../utils/cn';
import { useCategoriasPublicas, useProductosPublicos } from '../hooks/useCatalogo';
import { ProductoCard } from './ProductoCard';

interface CatalogoEmpresaProps {
  empresa: { slug: string; nombre: string };
  aceptaPedidos: boolean;
}

/** Catálogo público por categorías con búsqueda; agrega al carrito. */
export function CatalogoEmpresa({ empresa, aceptaPedidos }: CatalogoEmpresaProps) {
  const [categoria, setCategoria] = useState<string | undefined>();
  const [buscar, setBuscar] = useState('');
  const [pagina, setPagina] = useState(1);
  const categorias = useCategoriasPublicas(empresa.slug);
  const productos = useProductosPublicos(empresa.slug, {
    categoria,
    buscar: buscar.trim() || undefined,
    page: pagina,
  });
  const { agregar } = useCarrito();
  const { mostrar } = useToast();

  const elegirCategoria = (slug?: string) => {
    setCategoria(slug);
    setPagina(1);
  };

  const chip = (activo: boolean) =>
    cn(
      'min-h-11 rounded-full border px-4 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring',
      activo
        ? 'border-primary bg-surface-alt font-semibold text-text'
        : 'border-border-input text-text',
    );

  return (
    <section aria-label="Catálogo" className="flex flex-col gap-4">
      <Input
        label="Buscar producto"
        type="search"
        value={buscar}
        onChange={(e) => {
          setBuscar(e.target.value);
          setPagina(1);
        }}
      />
      {categorias.data && categorias.data.length > 0 && (
        <div role="group" aria-label="Categorías" className="flex gap-2 overflow-x-auto pb-1">
          <button
            type="button"
            aria-pressed={!categoria}
            className={chip(!categoria)}
            onClick={() => elegirCategoria()}
          >
            Todas
          </button>
          {categorias.data.map((c) => (
            <button
              key={c.uuid}
              type="button"
              aria-pressed={categoria === c.slug}
              className={cn(chip(categoria === c.slug), 'whitespace-nowrap')}
              onClick={() => elegirCategoria(c.slug)}
            >
              {c.nombre}
            </button>
          ))}
        </div>
      )}
      <QueryState consulta={productos} vacio={(p) => p.data.length === 0}>
        {(p) => (
          <>
            <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
              {p.data.map((producto) => (
                <li key={producto.uuid}>
                  <ProductoCard
                    producto={producto}
                    accion={
                      aceptaPedidos && (
                        <Button
                          size="sm"
                          onClick={() =>
                            agregar(empresa, {
                              producto: producto.uuid,
                              nombre: producto.nombre,
                              precio: producto.precio,
                            })
                              ? mostrar(MESSAGES.agregadoAlCarrito, 'success')
                              : mostrar(MESSAGES.otraCafeteria, 'danger')
                          }
                        >
                          Agregar
                        </Button>
                      )
                    }
                  />
                </li>
              ))}
            </ul>
            <Pagination
              pagina={p.meta.current_page}
              ultima={p.meta.last_page}
              onCambiar={setPagina}
            />
          </>
        )}
      </QueryState>
    </section>
  );
}
