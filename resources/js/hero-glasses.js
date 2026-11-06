import * as THREE from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { buildGlasses } from './three/glasses-model';

gsap.registerPlugin(ScrollTrigger);

const prefersReducedMotion = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const clamp01 = (value) => Math.min(1, Math.max(0, value));

/** Map overall scroll progress onto a single stage of the assembly story. */
const stage = (progress, from, to) => clamp01((progress - from) / (to - from));

const smoothstep = (t) => t * t * (3 - 2 * t);

function webglAvailable() {
    try {
        const canvas = document.createElement('canvas');

        return Boolean(
            window.WebGLRenderingContext &&
            (canvas.getContext('webgl2') || canvas.getContext('webgl')),
        );
    } catch {
        return false;
    }
}

/**
 * Premium 3D hero.
 *
 * The eyeglasses are assembled by scroll position, never by a timeline: every
 * frame reads the current progress and places each part accordingly, so
 * scrolling back up reverses the story exactly. Mouse parallax and the idle
 * float are layered on top in a separate group so they never fight the
 * assembly transforms.
 */
export function initHeroGlasses() {
    const section = document.querySelector('[data-hero-scroll]');
    const canvas = document.querySelector('[data-hero-canvas]');
    const holder = document.querySelector('[data-hero-canvas-holder]');

    if (!section || !canvas || !holder) {
        return;
    }

    // Fall back to the drawn artwork when WebGL is unavailable or blocked.
    if (!webglAvailable()) {
        section.classList.add('hero-static');
        holder.classList.add('hero-canvas--fallback');

        return;
    }

    const reducedMotion = prefersReducedMotion();

    const renderer = new THREE.WebGLRenderer({
        canvas,
        antialias: true,
        alpha: true,
        powerPreference: 'high-performance',
    });

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;

    const scene = new THREE.Scene();

    const pmremGenerator = new THREE.PMREMGenerator(renderer);
    const environmentTexture = pmremGenerator.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environment = environmentTexture;
    scene.environmentIntensity = 0.95;

    const camera = new THREE.PerspectiveCamera(30, 1, 0.1, 60);

    // --- studio lighting ----------------------------------------------------
    scene.add(new THREE.HemisphereLight(0xfff6e8, 0x2a251f, 0.5));

    const keyLight = new THREE.DirectionalLight(0xfff3e2, 2.1);
    keyLight.position.set(1.7, 4, 3.2);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.set(1024, 1024);
    keyLight.shadow.camera.near = 1;
    keyLight.shadow.camera.far = 12;
    keyLight.shadow.camera.left = -3.4;
    keyLight.shadow.camera.right = 3.4;
    keyLight.shadow.camera.top = 3;
    keyLight.shadow.camera.bottom = -3;
    keyLight.shadow.bias = -0.0006;
    keyLight.shadow.normalBias = 0.02;
    scene.add(keyLight);

    const fillLight = new THREE.DirectionalLight(0xe8eef4, 0.7);
    fillLight.position.set(-3.2, 1.1, 2.4);
    scene.add(fillLight);

    const rimLight = new THREE.DirectionalLight(0xffd9a8, 1.35);
    rimLight.position.set(-0.6, 1.8, -3.6);
    scene.add(rimLight);

    // The contact shadow is painted in CSS behind the transparent canvas, so it
    // stays crisp at any resolution and avoids a full-screen transparent quad.

    const parallax = new THREE.Group();
    scene.add(parallax);

    const model = buildGlasses();
    parallax.add(model.root);

    const { parts, fadeTargets } = model;

    // --- framing ------------------------------------------------------------
    // Declared rather than measured: the bounding box also contains the parts
    // while they are still scattered, which would zoom the camera out.
    const modelSize = new THREE.Vector3(3.12, 1.24, 2.2);
    let baseDistance = 6;

    function frameCamera() {
        const width = holder.clientWidth || 1;
        const height = holder.clientHeight || 1;
        const aspect = width / height;

        renderer.setSize(width, height, false);

        camera.aspect = aspect;

        const verticalFov = THREE.MathUtils.degToRad(camera.fov);
        const distanceForHeight = (modelSize.y / 2) / Math.tan(verticalFov / 2);
        const distanceForWidth =
            (modelSize.x / 2) / Math.tan(verticalFov / 2) / Math.max(aspect, 0.35);

        baseDistance = Math.max(distanceForHeight, distanceForWidth) * 1.12;

        camera.position.set(0, 0.06, baseDistance);
        camera.lookAt(0, 0, 0);
        camera.updateProjectionMatrix();
    }

    frameCamera();

    // --- animation state ----------------------------------------------------
    const pointer = { x: 0, y: 0 };
    const smoothPointer = { x: 0, y: 0 };
    const state = { progress: reducedMotion ? 1 : 0, target: reducedMotion ? 1 : 0 };

    const hasFinePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    function applyAssembly(progress) {
        const tFrame = smoothstep(stage(progress, 0, 0.26));
        const tLens = smoothstep(stage(progress, 0.16, 0.5));
        const tBridge = smoothstep(stage(progress, 0.36, 0.6));
        const tTemple = smoothstep(stage(progress, 0.48, 0.86));
        const tFinal = smoothstep(stage(progress, 0.72, 1));

        parts.frame.position.set(0, 0.22 * (1 - tFrame), -1.4 * (1 - tFrame));
        parts.frame.rotation.set(0.16 * (1 - tFrame), -0.5 * (1 - tFrame), 0);
        parts.frame.scale.setScalar(0.84 + 0.16 * tFrame);

        parts.lenses.forEach((lens, index) => {
            const side = index === 0 ? -1 : 1;

            lens.position.set(side * 0.85 * (1 - tLens), 0.02 * (1 - tLens), -0.55 * (1 - tLens));
            lens.scale.setScalar(0.6 + 0.4 * tLens);
            lens.material.opacity = 0.34 * tLens;
        });

        parts.bridge.position.set(0, 0.42 * (1 - tBridge), -0.3 * (1 - tBridge));
        parts.bridge.rotation.z = -0.4 * (1 - tBridge);
        parts.bridge.scale.setScalar(0.72 + 0.28 * tBridge);
        fadeTargets.bridge.forEach((material) => {
            material.opacity = tBridge;
        });

        parts.pads.position.set(0, -0.12 * (1 - tBridge), 0.1);
        parts.pads.scale.setScalar(0.6 + 0.4 * tBridge);
        fadeTargets.pads.forEach((material) => {
            material.opacity = tBridge;
        });

        parts.temples.forEach((temple, index) => {
            const side = index === 0 ? -1 : 1;

            temple.position.z = -0.02 - 1.23 * (1 - tTemple);
            temple.rotation.y = side * 0.28 * (1 - tTemple);
            temple.scale.z = 0.9 + 0.1 * tTemple;
        });
        // Keep the temples invisible until they are almost seated, otherwise
        // they ghost through the still-clear lenses while travelling.
        const templeOpacity = smoothstep(stage(tTemple, 0.45, 1));

        fadeTargets.temples.forEach((materials) => {
            materials.forEach((material) => {
                material.opacity = templeOpacity;
            });
        });

        // Final product: turn to a three-quarter view so the temples read, and
        // bring the camera a touch closer.
        model.root.rotation.y = -0.72 * tFinal;
        model.root.rotation.x = 0.05 * tFinal;
        model.root.position.set(-0.05 * tFinal, -0.02 * tFinal, 0);

        camera.position.z = baseDistance * (1 - 0.05 * tFinal);
        camera.position.y = 0.06 + 0.04 * tFinal;
        camera.lookAt(0, 0, 0);
    }

    applyAssembly(state.progress);

    if (!reducedMotion) {
        ScrollTrigger.create({
            trigger: section,
            start: 'top top',
            end: 'bottom bottom',
            onUpdate: (self) => {
                state.target = self.progress;
            },
        });

        // The scroll hint is only meaningful until the visitor starts.
        const hint = document.querySelector('[data-hero-scroll-hint]');

        if (hint) {
            ScrollTrigger.create({
                trigger: section,
                start: 'top top',
                end: '12% top',
                onUpdate: (self) => {
                    hint.style.opacity = String(1 - self.progress);
                },
            });
        }
    }

    if (hasFinePointer && !reducedMotion) {
        window.addEventListener(
            'pointermove',
            (event) => {
                if (event.pointerType === 'touch') {
                    return;
                }

                pointer.x = (event.clientX / window.innerWidth) * 2 - 1;
                pointer.y = (event.clientY / window.innerHeight) * 2 - 1;
            },
            { passive: true },
        );
    }

    // --- render loop --------------------------------------------------------
    const timer = new THREE.Timer();
    timer.connect(document);

    let frameId = null;
    let isVisible = true;

    function renderFrame(timestamp) {
        timer.update(timestamp);

        const delta = Math.min(timer.getDelta(), 0.05);
        const elapsed = timer.getElapsed();

        state.progress = THREE.MathUtils.damp(state.progress, state.target, 9, delta);
        smoothPointer.x = THREE.MathUtils.damp(smoothPointer.x, pointer.x, 4.5, delta);
        smoothPointer.y = THREE.MathUtils.damp(smoothPointer.y, pointer.y, 4.5, delta);

        applyAssembly(state.progress);

        // Restrained parallax: enough to feel physical, never theatrical.
        parallax.rotation.y = smoothPointer.x * 0.2;
        parallax.rotation.x = smoothPointer.y * 0.12;
        parallax.position.x = smoothPointer.x * 0.07;

        const float = Math.sin(elapsed * 0.8);
        parallax.position.y = float * 0.035 - smoothPointer.y * 0.04;
        parallax.rotation.z = Math.sin(elapsed * 0.55) * 0.008;

        renderer.render(scene, camera);

        frameId = requestAnimationFrame(renderFrame);
    }

    function startLoop() {
        if (frameId === null && !reducedMotion) {
            frameId = requestAnimationFrame(renderFrame);
        }
    }

    function stopLoop() {
        if (frameId !== null) {
            cancelAnimationFrame(frameId);
            frameId = null;
        }
    }

    if (reducedMotion) {
        renderer.render(scene, camera);
    } else {
        startLoop();
    }

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(
            ([entry]) => {
                isVisible = entry.isIntersecting;

                if (isVisible) {
                    startLoop();
                } else {
                    stopLoop();
                }
            },
            { rootMargin: '120px' },
        );

        observer.observe(holder);
    }

    let resizeFrame = null;

    const resizeObserver = new ResizeObserver(() => {
        if (resizeFrame !== null) {
            cancelAnimationFrame(resizeFrame);
        }

        resizeFrame = requestAnimationFrame(() => {
            frameCamera();
            applyAssembly(state.progress);

            if (reducedMotion || !isVisible) {
                renderer.render(scene, camera);
            }
        });
    });

    resizeObserver.observe(holder);
}
