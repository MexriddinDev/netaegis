export function Skeleton({ className = '', width, height }: { className?: string; width?: string | number; height?: string | number }) {
    return <span aria-hidden="true" className={`ui-skeleton ${className}`.trim()} style={{ width, height }} />;
}
