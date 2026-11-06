import * as THREE from 'three';

/**
 * AK Optic — procedural eyewear model.
 *
 * There is no verified 3D scan of the shop's own frames, so the model is built
 * from primitives at real proportions: extruded acetate rims, curved
 * transmissive lenses, a tubular bridge, metal hinges, rivets and folding
 * temples. Every element is its own object so the hero can assemble them
 * independently while scrolling.
 */
export const FRAME_SPEC = {
    lensWidth: 1.46,
    lensHeight: 1.06,
    cornerRadius: 0.34,
    rimThickness: 0.095,
    rimDepth: 0.16,
    gap: 0.18,
    templeLength: 1.02,
};

const COLORS = {
    acetate: 0x0e0c0a,
    bronze: 0x9a7642,
    bronzeDeep: 0x6b4f2c,
};

/** Rounded-rectangle outline, used for rims, lenses and temple profiles. */
function roundedRectShape(width, height, radius) {
    const shape = new THREE.Shape();
    const x = -width / 2;
    const y = -height / 2;
    const r = Math.min(radius, width / 2, height / 2);

    shape.moveTo(x + r, y);
    shape.lineTo(x + width - r, y);
    shape.quadraticCurveTo(x + width, y, x + width, y + r);
    shape.lineTo(x + width, y + height - r);
    shape.quadraticCurveTo(x + width, y + height, x + width - r, y + height);
    shape.lineTo(x + r, y + height);
    shape.quadraticCurveTo(x, y + height, x, y + height - r);
    shape.lineTo(x, y + r);
    shape.quadraticCurveTo(x, y, x + r, y);

    return shape;
}

/**
 * Rim: the rounded outline minus its lens opening, extruded with a bevel so the
 * acetate catches the studio light on every edge.
 */
function createRimGeometry() {
    const { lensWidth, lensHeight, cornerRadius, rimThickness, rimDepth } = FRAME_SPEC;

    const outer = roundedRectShape(lensWidth, lensHeight, cornerRadius);
    const innerShape = roundedRectShape(
        lensWidth - rimThickness * 2,
        lensHeight - rimThickness * 2,
        cornerRadius - rimThickness,
    );

    outer.holes.push(new THREE.Path(innerShape.getPoints(48)));

    const geometry = new THREE.ExtrudeGeometry(outer, {
        depth: rimDepth,
        curveSegments: 32,
        bevelEnabled: true,
        bevelThickness: 0.022,
        bevelSize: 0.024,
        bevelSegments: 3,
    });

    geometry.center();

    return geometry;
}

/** Slightly domed lens so reflections sweep across it instead of sitting flat. */
function createLensGeometry() {
    const { lensWidth, lensHeight, cornerRadius, rimThickness } = FRAME_SPEC;

    const shape = roundedRectShape(
        lensWidth - rimThickness * 2 + 0.03,
        lensHeight - rimThickness * 2 + 0.03,
        Math.max(cornerRadius - rimThickness, 0.08),
    );

    const geometry = new THREE.ShapeGeometry(shape, 32);
    const position = geometry.attributes.position;
    const halfWidth = lensWidth / 2;
    const halfHeight = lensHeight / 2;

    for (let index = 0; index < position.count; index += 1) {
        const x = position.getX(index) / halfWidth;
        const y = position.getY(index) / halfHeight;
        const z = 0.055 * (1 - Math.min(1, x * x + y * y));

        position.setZ(index, z);
    }

    position.needsUpdate = true;
    geometry.computeVertexNormals();

    return geometry;
}

function createBridge() {
    const { gap } = FRAME_SPEC;
    const half = gap / 2;

    const curve = new THREE.CatmullRomCurve3([
        new THREE.Vector3(-half - 0.08, 0.2, 0.02),
        new THREE.Vector3(-half * 0.6, 0.31, 0.055),
        new THREE.Vector3(0, 0.33, 0.06),
        new THREE.Vector3(half * 0.6, 0.31, 0.055),
        new THREE.Vector3(half + 0.08, 0.2, 0.02),
    ]);

    return new THREE.TubeGeometry(curve, 48, 0.05, 14, false);
}

function createTempleProfile() {
    const { templeLength } = FRAME_SPEC;

    const shape = roundedRectShape(templeLength, 0.1, 0.045);
    const geometry = new THREE.ExtrudeGeometry(shape, {
        depth: 0.035,
        curveSegments: 16,
        bevelEnabled: true,
        bevelThickness: 0.008,
        bevelSize: 0.008,
        bevelSegments: 2,
    });

    geometry.center();

    // The profile is built along +X; rotate it so the arm runs backwards (-Z).
    geometry.rotateY(Math.PI / 2);

    return geometry;
}

function createEarpieceGeometry() {
    const curve = new THREE.CatmullRomCurve3([
        new THREE.Vector3(0, 0, 0),
        new THREE.Vector3(0, -0.04, -0.16),
        new THREE.Vector3(0, -0.16, -0.3),
    ]);

    return new THREE.TubeGeometry(curve, 24, 0.036, 10, false);
}

/**
 * One temple: hinge block, acetate arm and a curved earpiece, grouped around a
 * pivot that sits on the rim so the arm can unfold during the scroll story.
 */
function createTemple(side, materials) {
    const { templeLength } = FRAME_SPEC;

    const temple = new THREE.Group();

    const hinge = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.13, 0.1), materials.bronze);
    hinge.position.set(0, 0, 0.01);
    hinge.castShadow = true;

    const arm = new THREE.Mesh(createTempleProfile(), materials.acetate);
    arm.position.z = -templeLength / 2 + 0.02;
    arm.castShadow = true;
    arm.receiveShadow = true;

    const earpiece = new THREE.Mesh(createEarpieceGeometry(), materials.acetate);
    earpiece.position.set(0, -0.01, -templeLength + 0.04);
    earpiece.castShadow = true;

    // Metal core line along the top of the arm catches the key light.
    const core = new THREE.Mesh(
        new THREE.BoxGeometry(0.012, 0.014, templeLength - 0.1),
        materials.bronze,
    );
    core.position.set(side * 0.032, 0.034, -templeLength / 2);

    temple.add(hinge, arm, earpiece, core);

    return temple;
}

export function buildGlasses() {
    const { lensWidth, lensHeight, gap, rimDepth } = FRAME_SPEC;

    const materials = {
        acetate: new THREE.MeshPhysicalMaterial({
            color: COLORS.acetate,
            roughness: 0.32,
            metalness: 0,
            clearcoat: 1,
            clearcoatRoughness: 0.1,
            envMapIntensity: 0.55,
        }),
        bronze: new THREE.MeshStandardMaterial({
            color: COLORS.bronze,
            roughness: 0.35,
            metalness: 1,
            envMapIntensity: 0.7,
        }),
        bronzeDeep: new THREE.MeshStandardMaterial({
            color: COLORS.bronzeDeep,
            roughness: 0.42,
            metalness: 1,
            envMapIntensity: 0.6,
        }),
        // Demonstration lenses: a faint smoke tint with a hard specular sweep.
        // Real transmission is skipped deliberately — it distorts the studio
        // shadow behind the frame and costs a full extra render pass.
        lens: new THREE.MeshPhysicalMaterial({
            color: 0xd9e2df,
            roughness: 0.02,
            metalness: 0,
            clearcoat: 1,
            clearcoatRoughness: 0.02,
            transparent: true,
            opacity: 0,
            depthWrite: false,
            side: THREE.DoubleSide,
            envMapIntensity: 1.15,
            ior: 1.5,
            specularIntensity: 1,
        }),
        silicone: new THREE.MeshPhysicalMaterial({
            color: 0xf4efe6,
            roughness: 0.45,
            metalness: 0,
            transmission: 0.55,
            thickness: 0.12,
            ior: 1.42,
            transparent: true,
            opacity: 0.9,
        }),
    };

    const root = new THREE.Group();
    root.name = 'eyeglasses';

    const lensCenter = (lensWidth + gap) / 2;

    // --- frame (rims + rivets) ---------------------------------------------
    const frame = new THREE.Group();
    frame.name = 'frame';

    const rimGeometry = createRimGeometry();
    const rivetGeometry = new THREE.CylinderGeometry(0.019, 0.019, 0.026, 14);

    [-1, 1].forEach((side) => {
        const rim = new THREE.Mesh(rimGeometry, materials.acetate);
        rim.position.set(side * lensCenter, 0, 0);
        rim.castShadow = true;
        rim.receiveShadow = true;
        frame.add(rim);

        const rivet = new THREE.Mesh(rivetGeometry, materials.bronze);
        rivet.rotation.x = Math.PI / 2;
        rivet.position.set(
            side * (lensCenter + lensWidth / 2 - 0.14),
            lensHeight / 2 - 0.17,
            rimDepth / 2 + 0.005,
        );
        rivet.castShadow = true;
        frame.add(rivet);
    });

    // --- lenses -------------------------------------------------------------
    const lensGeometry = createLensGeometry();

    const lenses = [-1, 1].map((side) => {
        const lens = new THREE.Mesh(lensGeometry, materials.lens.clone());
        lens.position.set(side * lensCenter, 0, 0.012);
        lens.name = side < 0 ? 'lens-left' : 'lens-right';
        root.add(lens);

        return lens;
    });

    // --- bridge -------------------------------------------------------------
    const bridge = new THREE.Mesh(createBridge(), materials.bronzeDeep);
    bridge.name = 'bridge';
    bridge.castShadow = true;

    // --- nose pads ----------------------------------------------------------
    const pads = new THREE.Group();
    pads.name = 'nose-pads';

    [-1, 1].forEach((side) => {
        const stem = new THREE.Mesh(
            new THREE.CylinderGeometry(0.009, 0.009, 0.12, 10),
            materials.bronze,
        );
        stem.rotation.z = side * 0.42;
        stem.position.set(side * 0.085, 0.02, -0.07);

        // Pads sit behind the front plane, resting toward the face, exactly as
        // they do on a real metal frame.
        const pad = new THREE.Mesh(new THREE.SphereGeometry(0.045, 18, 14), materials.silicone);
        pad.scale.set(0.7, 1.15, 0.55);
        pad.position.set(side * 0.135, -0.04, -0.12);

        pads.add(stem, pad);
    });

    // --- temples ------------------------------------------------------------
    const hingeOffset = lensCenter + lensWidth / 2 - 0.06;
    const temples = [-1, 1].map((side) => {
        const temple = createTemple(side, materials);
        temple.name = side < 0 ? 'temple-left' : 'temple-right';
        temple.position.set(side * hingeOffset, 0.34, -0.02);
        root.add(temple);

        return temple;
    });

    root.add(frame, bridge, pads);

    /**
     * Parts that arrive later in the story get their own material instances so
     * they can fade in independently of the frame, which shares its acetate.
     */
    const fadeMaterials = (object) => {
        const list = [];

        object.traverse((child) => {
            if (!child.isMesh) {
                return;
            }

            child.material = child.material.clone();
            child.material.transparent = true;
            child.material.opacity = 0;
            list.push(child.material);
        });

        return list;
    };

    const fadeTargets = {
        bridge: fadeMaterials(bridge),
        pads: fadeMaterials(pads),
        temples: temples.map((temple) => fadeMaterials(temple)),
    };

    // Every part starts scattered so the first painted frame matches stage 1.
    frame.position.set(0, 0.22, -1.4);
    frame.rotation.set(0.16, -0.5, 0);
    frame.scale.setScalar(0.84);

    lenses[0].position.set(-lensCenter - 0.85, 0.02, -0.55);
    lenses[1].position.set(lensCenter + 0.85, 0.02, -0.55);
    lenses.forEach((lens) => lens.scale.setScalar(0.6));

    bridge.position.set(0, 0.42, -0.3);
    bridge.scale.setScalar(0.7);

    pads.position.set(0, -0.12, 0.1);
    pads.scale.setScalar(0.6);

    // Temples wait behind the frame and slide forward into the hinge, so they
    // never sweep across the lenses while assembling.
    temples.forEach((temple) => {
        temple.position.z = -1.25;
        temple.scale.z = 0.9;
    });

    return {
        root,
        parts: {
            frame,
            lenses,
            bridge,
            pads,
            temples,
            leftLens: lenses[0],
            rightLens: lenses[1],
            leftTemple: temples[0],
            rightTemple: temples[1],
        },
        fadeTargets,
        materials,
    };
}

export function disposeGlasses(model) {
    model.root.traverse((object) => {
        if (object.geometry) {
            object.geometry.dispose();
        }
    });

    Object.values(model.materials).forEach((material) => material.dispose());
    model.parts.lenses.forEach((lens) => lens.material.dispose());
}
