import csv
import io
import os
from datetime import datetime

from flask import Flask, render_template, request, redirect, url_for, flash, Response
from flask import send_file
from sqlalchemy import create_engine, Column, Integer, String, Boolean, DateTime, ForeignKey, UniqueConstraint
from sqlalchemy.orm import sessionmaker, declarative_base, relationship, scoped_session
import pandas as pd

Base = declarative_base()

# Models
class Location(Base):
    __tablename__ = 'locations'
    id = Column(Integer, primary_key=True)
    name = Column(String, nullable=False, unique=True)
    address = Column(String, nullable=True)
    active = Column(Boolean, default=True)
    terms_agreed = Column(Boolean, default=False)
    signer_name = Column(String, nullable=True)
    agreed_at = Column(DateTime, nullable=True)
    signature_data = Column(String, nullable=True)  # data URL (PNG) saved as text

    inventories = relationship("Inventory", back_populates="location", cascade="all, delete-orphan")


class Product(Base):
    __tablename__ = 'products'
    id = Column(Integer, primary_key=True)
    sku = Column(String, nullable=False, unique=True)
    name = Column(String, nullable=False)

    inventories = relationship("Inventory", back_populates="product", cascade="all, delete-orphan")


class Inventory(Base):
    __tablename__ = 'inventories'
    id = Column(Integer, primary_key=True)
    location_id = Column(Integer, ForeignKey('locations.id'), nullable=False)
    product_id = Column(Integer, ForeignKey('products.id'), nullable=False)
    quantity = Column(Integer, default=0)

    location = relationship("Location", back_populates="inventories")
    product = relationship("Product", back_populates="inventories")

    __table_args__ = (
        UniqueConstraint('location_id', 'product_id', name='uq_location_product'),
    )


def create_app():
    app = Flask(__name__)
    app.secret_key = os.getenv("SECRET_KEY", "dev-secret")

    db_url = os.getenv("DATABASE_URL", "sqlite:///warehouse.db")
    engine = create_engine(db_url, echo=False, future=True)
    Base.metadata.create_all(engine)
    SessionLocal = scoped_session(sessionmaker(bind=engine, autoflush=False, autocommit=False))

    def get_db():
        return SessionLocal()

    @app.teardown_appcontext
    def remove_session(exception=None):
        SessionLocal.remove()

    @app.route("/")
    def index():
        return redirect(url_for("locations"))

    # Locations list + search + add
    @app.route("/locations", methods=["GET", "POST"])
    def locations():
        db = get_db()
        if request.method == "POST":
            name = request.form.get("name", "").strip()
            address = request.form.get("address", "").strip()
            if not name:
                flash("Location name is required.", "error")
                return redirect(url_for("locations"))
            # create
            if db.query(Location).filter(Location.name == name).first():
                flash("Location with this name already exists.", "error")
            else:
                loc = Location(name=name, address=address)
                db.add(loc)
                db.commit()
                flash("Location added.", "success")
            return redirect(url_for("locations"))

        q = request.args.get("q", "").strip()
        query = db.query(Location)
        if q:
            like = f"%{q}%"
            query = query.filter(Location.name.ilike(like))
        locations = query.order_by(Location.name.asc()).all()
        return render_template("locations.html", locations=locations, q=q)

    @app.route("/locations/export.csv")
    def export_locations_csv():
        db = get_db()
        output = io.StringIO()
        writer = csv.writer(output)
        writer.writerow(["id", "name", "address", "active", "terms_agreed", "signer_name", "agreed_at"])
        for loc in db.query(Location).order_by(Location.id.asc()).all():
            writer.writerow([
                loc.id, loc.name, loc.address or "", loc.active,
                loc.terms_agreed, loc.signer_name or "",
                loc.agreed_at.isoformat() if loc.agreed_at else ""
            ])
        return Response(output.getvalue(), mimetype="text/csv",
                        headers={"Content-Disposition": "attachment; filename=locations.csv"})

    @app.route("/locations/<int:location_id>/delete", methods=["POST"])
    def delete_location(location_id):
        db = get_db()
        loc = db.query(Location).get(location_id)
        if not loc:
            flash("Location not found.", "error")
        else:
            db.delete(loc)
            db.commit()
            flash("Location deleted.", "success")
        return redirect(url_for("locations"))

    # Location detail: inventory + terms
    @app.route("/locations/<int:location_id>")
    def location_detail(location_id):
        db = get_db()
        loc = db.query(Location).get(location_id)
        if not loc:
            flash("Location not found.", "error")
            return redirect(url_for("locations"))
        products = db.query(Product).order_by(Product.sku.asc()).all()
        return render_template("location_detail.html", location=loc, products=products)

    @app.route("/locations/<int:location_id>/inventory/add", methods=["POST"])
    def add_inventory(location_id):
        db = get_db()
        loc = db.query(Location).get(location_id)
        if not loc:
            flash("Location not found.", "error")
            return redirect(url_for("locations"))

        product_sku = request.form.get("product_sku", "").strip()
        quantity = request.form.get("quantity", "0").strip()
        try:
            quantity = int(quantity)
        except ValueError:
            quantity = 0

        product = db.query(Product).filter(Product.sku == product_sku).first()
        if not product:
            flash("Product not found with given SKU.", "error")
            return redirect(url_for("location_detail", location_id=location_id))

        inv = db.query(Inventory).filter_by(location_id=loc.id, product_id=product.id).first()
        if inv:
            inv.quantity += quantity
        else:
            inv = Inventory(location_id=loc.id, product_id=product.id, quantity=quantity)
            db.add(inv)
        db.commit()
        flash("Inventory updated.", "success")
        return redirect(url_for("location_detail", location_id=location_id))

    @app.route("/locations/<int:location_id>/inventory/<int:inv_id>/delete", methods=["POST"])
    def delete_inventory(location_id, inv_id):
        db = get_db()
        inv = db.query(Inventory).get(inv_id)
        if inv:
            db.delete(inv)
            db.commit()
            flash("Inventory entry deleted.", "success")
        else:
            flash("Inventory entry not found.", "error")
        return redirect(url_for("location_detail", location_id=location_id))

    @app.route("/locations/<int:location_id>/terms", methods=["POST"])
    def submit_terms(location_id):
        db = get_db()
        loc = db.query(Location).get(location_id)
        if not loc:
            flash("Location not found.", "error")
            return redirect(url_for("locations"))
        signer_name = request.form.get("signer_name", "").strip()
        signature_data = request.form.get("signature_data", "").strip()
        agreed = request.form.get("agree") == "on"

        if not agreed or not signer_name or not signature_data:
            flash("You must agree to terms, provide your name, and e-sign.", "error")
            return redirect(url_for("location_detail", location_id=location_id))

        loc.terms_agreed = True
        loc.signer_name = signer_name
        loc.agreed_at = datetime.utcnow()
        loc.signature_data = signature_data  # data URL string
        db.commit()
        flash("Terms accepted.", "success")
        return redirect(url_for("location_detail", location_id=location_id))

    # Products catalog CRUD + import/export
    @app.route("/products", methods=["GET", "POST"])
    def products():
        db = get_db()
        if request.method == "POST":
            name = request.form.get("name", "").strip()
            sku = request.form.get("sku", "").strip()
            if not name or not sku:
                flash("Name and SKU are required.", "error")
                return redirect(url_for("products"))
            if db.query(Product).filter(Product.sku == sku).first():
                flash("SKU already exists.", "error")
            else:
                p = Product(name=name, sku=sku)
                db.add(p)
                db.commit()
                flash("Product added.", "success")
            return redirect(url_for("products"))

        products = db.query(Product).order_by(Product.sku.asc()).all()
        return render_template("products.html", products=products)

    @app.route("/products/<int:product_id>/delete", methods=["POST"])
    def delete_product(product_id):
        db = get_db()
        p = db.query(Product).get(product_id)
        if p:
            db.delete(p)
            db.commit()
            flash("Product deleted.", "success")
        else:
            flash("Product not found.", "error")
        return redirect(url_for("products"))

    @app.route("/products/import", methods=["POST"])
    def import_products():
        db = get_db()
        file = request.files.get("file")
        if not file:
            flash("No file uploaded.", "error")
            return redirect(url_for("products"))
        try:
            df = pd.read_excel(file)
        except Exception as e:
            flash(f"Failed to read Excel file: {e}", "error")
            return redirect(url_for("products"))
        # Expect columns: Name, SKU
        expected = {"Name", "SKU"}
        if not expected.issubset(set(df.columns)):
            flash("Excel must contain columns: Name, SKU", "error")
            return redirect(url_for("products"))

        added = 0
        updated = 0
        for _, row in df.iterrows():
            name = str(row["Name"]).strip()
            sku = str(row["SKU"]).strip()
            if not name or not sku:
                continue
            existing = db.query(Product).filter(Product.sku == sku).first()
            if existing:
                if existing.name != name:
                    existing.name = name
                    updated += 1
            else:
                db.add(Product(name=name, sku=sku))
                added += 1
        db.commit()
        flash(f"Import complete. Added {added}, Updated {updated}.", "success")
        return redirect(url_for("products"))

    @app.route("/products/export.csv")
    def export_products_csv():
        db = get_db()
        output = io.StringIO()
        writer = csv.writer(output)
        writer.writerow(["id", "sku", "name"])
        for p in db.query(Product).order_by(Product.id.asc()).all():
            writer.writerow([p.id, p.sku, p.name])
        return Response(output.getvalue(), mimetype="text/csv",
                        headers={"Content-Disposition": "attachment; filename=products.csv"})

    @app.route("/inventory/export.csv")
    def export_inventory_csv():
        db = get_db()
        output = io.StringIO()
        writer = csv.writer(output)
        writer.writerow(["location_id", "location_name", "product_id", "product_sku", "product_name", "quantity"])
        q = db.query(Inventory).join(Location).join(Product).order_by(Location.name.asc(), Product.sku.asc()).all()
        for inv in q:
            writer.writerow([
                inv.location.id, inv.location.name, inv.product.id, inv.product.sku, inv.product.name, inv.quantity
            ])
        return Response(output.getvalue(), mimetype="text/csv",
                        headers={"Content-Disposition": "attachment; filename=inventory.csv"})

    # Admin dashboard
    @app.route("/admin")
    def admin():
        db = get_db()
        total_products = db.query(Product).count()
        total_locations = db.query(Location).count()
        total_quantity = sum(inv.quantity for inv in db.query(Inventory).all())
        per_location = []
        for loc in db.query(Location).order_by(Location.name.asc()).all():
            qty = sum(inv.quantity for inv in loc.inventories)
            distinct_products = len(loc.inventories)
            per_location.append({"location": loc, "total_quantity": qty, "distinct_products": distinct_products})
        return render_template(
            "admin.html",
            total_products=total_products,
            total_locations=total_locations,
            total_quantity=total_quantity,
            per_location=per_location
        )

    # Health check for deployment platforms
    @app.route("/health")
    def health():
        return {"status": "ok"}, 200

    return app


if __name__ == "__main__":
    app = create_app()
    app.run(debug=True, host="0.0.0.0", port=int(os.getenv("PORT", "5000")))