import * as THREE from 'three';

/**
 * Lightweight interactive Three.js neural-network sphere for the landing hero.
 * Gracefully degrades to the CSS/SVG fallback if WebGL is unavailable or disabled.
 */
function supportsWebGL() {
    try {
        const canvas = document.createElement('canvas');
        return Boolean(
            window.WebGLRenderingContext &&
                (canvas.getContext('webgl2') || canvas.getContext('webgl') || canvas.getContext('experimental-webgl'))
        );
    } catch {
        return false;
    }
}

function initHero3D() {
    const container = document.getElementById('hero-3d-canvas');
    if (!container || !supportsWebGL()) {
        return;
    }

    const fallback = container.parentElement?.querySelector('.hero-3d-fallback');
    const prefersReducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    const isMobile = window.innerWidth < 768;

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({
            antialias: !isMobile,
            alpha: true,
            powerPreference: 'low-power',
        });
    } catch {
        return;
    }

    const width = container.clientWidth || 420;
    const height = container.clientHeight || 420;

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, isMobile ? 1.25 : 1.5));
    renderer.setSize(width, height);
    renderer.setClearColor(0x000000, 0);

    container.appendChild(renderer.domElement);
    if (fallback) {
        fallback.style.opacity = '0';
        fallback.style.pointerEvents = 'none';
    }

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(45, width / height, 0.1, 100);
    camera.position.z = 5.4;

    const group = new THREE.Group();
    scene.add(group);

    // 1. Subtle wireframe icosahedron core
    const wireGeo = new THREE.IcosahedronGeometry(1.45, 1);
    const wireMat = new THREE.MeshBasicMaterial({
        color: 0xc89b3c,
        wireframe: true,
        transparent: true,
        opacity: 0.2,
    });
    const wireMesh = new THREE.Mesh(wireGeo, wireMat);
    group.add(wireMesh);

    // 2. Neural node particles distributed evenly on a Fibonacci sphere
    const nodeCount = isMobile ? 70 : 128;
    const radius = 1.9;
    const positions = new Float32Array(nodeCount * 3);
    const colors = new Float32Array(nodeCount * 3);
    const nodes = [];

    const colorA = new THREE.Color(0xc89b3c); // rich gold
    const colorB = new THREE.Color(0xf59e0b); // warm amber

    const goldenAngle = Math.PI * (3 - Math.sqrt(5));
    for (let i = 0; i < nodeCount; i++) {
        const y = 1 - (i / (nodeCount - 1)) * 2;
        const r = Math.sqrt(Math.max(0, 1 - y * y));
        const theta = goldenAngle * i;
        const jitter = 0.94 + Math.random() * 0.14;

        const x = Math.cos(theta) * r * radius * jitter;
        const py = y * radius * jitter;
        const z = Math.sin(theta) * r * radius * jitter;

        positions[i * 3] = x;
        positions[i * 3 + 1] = py;
        positions[i * 3 + 2] = z;
        nodes.push(new THREE.Vector3(x, py, z));

        const mixed = colorA.clone().lerp(colorB, (y + 1) * 0.5);
        colors[i * 3] = mixed.r;
        colors[i * 3 + 1] = mixed.g;
        colors[i * 3 + 2] = mixed.b;
    }

    const pointsGeo = new THREE.BufferGeometry();
    pointsGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    pointsGeo.setAttribute('color', new THREE.BufferAttribute(colors, 3));

    const pointsMat = new THREE.PointsMaterial({
        size: isMobile ? 0.065 : 0.055,
        vertexColors: true,
        transparent: true,
        opacity: 0.9,
        depthWrite: false,
    });
    const points = new THREE.Points(pointsGeo, pointsMat);
    group.add(points);

    // 3. Thin neural edges connecting nearby nodes
    const lineCoords = [];
    const maxDistance = isMobile ? 0.95 : 0.85;
    for (let i = 0; i < nodeCount; i++) {
        let connections = 0;
        for (let j = i + 1; j < nodeCount && connections < 3; j++) {
            if (nodes[i].distanceTo(nodes[j]) <= maxDistance) {
                lineCoords.push(
                    nodes[i].x,
                    nodes[i].y,
                    nodes[i].z,
                    nodes[j].x,
                    nodes[j].y,
                    nodes[j].z
                );
                connections++;
            }
        }
    }

    const lineGeo = new THREE.BufferGeometry();
    lineGeo.setAttribute('position', new THREE.Float32BufferAttribute(lineCoords, 3));
    const lineMat = new THREE.LineBasicMaterial({
        color: 0xfde68a,
        transparent: true,
        opacity: 0.16,
        depthWrite: false,
    });
    const lines = new THREE.LineSegments(lineGeo, lineMat);
    group.add(lines);

    // Smooth mouse-reactive parallax target
    let targetX = 0;
    let targetY = 0;
    let isVisible = true;
    let isTabActive = !document.hidden;
    let rafId = null;

    const handlePointerMove = (e) => {
        const rect = container.getBoundingClientRect();
        const normX = ((e.clientX - rect.left) / Math.max(rect.width, 1)) * 2 - 1;
        const normY = ((e.clientY - rect.top) / Math.max(rect.height, 1)) * 2 - 1;
        targetX = Math.max(-1, Math.min(1, normX)) * 0.45;
        targetY = Math.max(-1, Math.min(1, normY)) * 0.35;
    };

    const handleResize = () => {
        const nextW = container.clientWidth || 420;
        const nextH = container.clientHeight || 420;
        camera.aspect = nextW / nextH;
        camera.updateProjectionMatrix();
        renderer.setSize(nextW, nextH);
    };

    const handleVisibility = () => {
        isTabActive = !document.hidden;
        if (isTabActive && isVisible && !rafId) {
            animate();
        }
    };

    let observer = null;
    if ('IntersectionObserver' in window) {
        observer = new IntersectionObserver(
            (entries) => {
                isVisible = entries.some((entry) => entry.isIntersecting);
                if (isVisible && isTabActive && !rafId) {
                    animate();
                }
            },
            { threshold: 0.05 }
        );
        observer.observe(container);
    }

    window.addEventListener('pointermove', handlePointerMove, { passive: true });
    window.addEventListener('resize', handleResize, { passive: true });
    document.addEventListener('visibilitychange', handleVisibility);

    const animate = () => {
        if (!isVisible || !isTabActive) {
            rafId = null;
            return;
        }

        if (!prefersReducedMotion) {
            group.rotation.y += 0.0028;
            wireMesh.rotation.x -= 0.0018;
        }

        group.rotation.x += (targetY - group.rotation.x) * 0.04;
        group.rotation.z += (-targetX * 0.25 - group.rotation.z) * 0.04;

        renderer.render(scene, camera);
        rafId = requestAnimationFrame(animate);
    };

    animate();

    // Cleanup on navigation
    window.addEventListener('pagehide', () => {
        if (rafId) cancelAnimationFrame(rafId);
        observer?.disconnect();
        window.removeEventListener('pointermove', handlePointerMove);
        window.removeEventListener('resize', handleResize);
        document.removeEventListener('visibilitychange', handleVisibility);
        wireGeo.dispose();
        wireMat.dispose();
        pointsGeo.dispose();
        pointsMat.dispose();
        lineGeo.dispose();
        lineMat.dispose();
        renderer.dispose();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHero3D);
} else {
    initHero3D();
}
